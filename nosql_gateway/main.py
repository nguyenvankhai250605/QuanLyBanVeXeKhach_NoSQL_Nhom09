"""Private adapter for Laravel; each endpoint maps to a concrete NoSQL operation."""
import os
import re
import secrets
import uuid
import logging
from datetime import datetime, timezone
from functools import lru_cache
from zoneinfo import ZoneInfo
from threading import Lock
from typing import Literal
from fastapi import FastAPI, Depends, Header, HTTPException, Query
from fastapi.responses import JSONResponse
from pydantic import BaseModel, Field
from bson import ObjectId
from pymongo import MongoClient, ASCENDING, DESCENDING, ReturnDocument
from pymongo.errors import DuplicateKeyError, PyMongoError
from redis import Redis
from redis.exceptions import RedisError
from cassandra.cluster import Cluster
from cassandra import ConsistencyLevel, DriverException
from cassandra.query import SimpleStatement

logging.basicConfig(level=logging.INFO)
log = logging.getLogger('nosql')

def authorize(x_nosql_token: str = Header(default='')):
    expected = os.getenv('NOSQL_TOKEN', '')
    if not expected or not secrets.compare_digest(expected, x_nosql_token):
        raise HTTPException(401, 'Unauthorized')

app = FastAPI(title='Ve Xe NoSQL adapter', dependencies=[Depends(authorize)])

import arango_store

@app.exception_handler(arango_store.ArangoUnavailable)
def graph_unavailable(_, exc):
    log.warning('ArangoDB operation unavailable: %s', type(exc).__name__)
    return JSONResponse(status_code=503, content={'detail': 'Mạng lưới tuyến tạm thời chưa khả dụng.'})

@app.exception_handler(PyMongoError)
@app.exception_handler(RedisError)
@app.exception_handler(DriverException)
def unavailable(_, exc):
    log.error('NoSQL dependency unavailable: %s', type(exc).__name__)
    return JSONResponse(status_code=503, content={'detail': 'Dịch vụ dữ liệu tạm thời không khả dụng.'})

@lru_cache
def mongo():
    return MongoClient(os.getenv('MONGO_URI', 'mongodb://mongo:27017'), serverSelectionTimeoutMS=1800, connectTimeoutMS=1500, socketTimeoutMS=2500, tz_aware=True)[os.getenv('MONGO_DATABASE', 'vexe_nosql')]

@lru_cache
def redis_db():
    return Redis.from_url(os.getenv('REDIS_URL', 'redis://redis:6379/0'), decode_responses=True, socket_connect_timeout=1, socket_timeout=1)

_session = None
_cluster = None
_cql_lock = Lock()
def cql():
    global _session, _cluster
    with _cql_lock:
        if _session is None:
            cluster = Cluster(os.getenv('CASSANDRA_HOSTS', 'cassandra').split(','), connect_timeout=3, control_connection_timeout=3)
            try:
                session = cluster.connect()
                session.default_timeout = 3
                session.execute("CREATE KEYSPACE IF NOT EXISTS vexe_logs WITH replication = {'class':'SimpleStrategy','replication_factor':1}")
                session.execute('CREATE TABLE IF NOT EXISTS vexe_logs.user_activity_logs (user_id bigint, year_month text, event_time timestamp, event_id uuid, action_type text, target_id text, description text, PRIMARY KEY ((user_id, year_month), event_time, event_id)) WITH CLUSTERING ORDER BY (event_time DESC, event_id ASC)')
                _session, _cluster = session, cluster
            except Exception:
                cluster.shutdown()
                raise
        return _session

_indexes_lock = Lock()
_indexes_ready = False
def collections():
    global _indexes_ready
    db = mongo()
    if not _indexes_ready:
        with _indexes_lock:
            if not _indexes_ready:
                db.reviews.create_index([('userId', 1), ('lichChayId', 1)], unique=True)
                db.reviews.create_index([('lichChayId', 1), ('createdAt', -1)])
                db.reviews.create_index([('tuyenId', 1), ('createdAt', -1)])
                db.news_comments.create_index([('newsId', 1), ('createdAt', -1)])
                db.news_comments.create_index([('userId', 1), ('createdAt', -1)])
                _indexes_ready = True
    return db

def output(doc):
    if doc is None: return None
    return {('id' if k == '_id' else k): (str(v) if isinstance(v, ObjectId) else v.isoformat() if isinstance(v, datetime) else v) for k,v in doc.items()}

def object_id(s):
    if not ObjectId.is_valid(s): raise HTTPException(404, 'Không tìm thấy nội dung.')
    return ObjectId(s)

class Content(BaseModel):
    userId: int = Field(gt=0)
    displayName: str = Field(min_length=1, max_length=100)
    content: str = Field(min_length=1, max_length=2000)
    lichChayId: int | None = Field(default=None, gt=0)
    tuyenId: int | None = Field(default=None, gt=0)
    newsId: int | None = Field(default=None, gt=0)
    rating: int | None = Field(default=None, ge=1, le=5)

class Edit(BaseModel):
    actorId: int = Field(gt=0)
    content: str = Field(min_length=1, max_length=2000)
    rating: int | None = Field(default=None, ge=1, le=5)

class Actor(BaseModel):
    actorId: int = Field(gt=0)
    isAdmin: bool = False

Kind = Literal['reviews', 'news_comments']

@app.get('/health')
def health():
    result = {}
    for name, fn in [('mongodb', lambda: mongo().command('ping')), ('redis', lambda: redis_db().ping()), ('cassandra', lambda: cql().execute('SELECT release_version FROM system.local')), ('arangodb', lambda: arango_store.request('GET', '/_api/version', system=True))]:
        try:
            fn(); result[name] = 'ok'
        except Exception as exc:
            log.warning('%s health: %s', name, type(exc).__name__); result[name] = 'unavailable'
    return result

@app.get('/content/{kind}')
def content_list(kind: Kind, target: int | None = Query(default=None, gt=0), user: int | None = Query(default=None, gt=0), rating: int | None = Query(default=None, ge=1, le=5), q: str = Query(default='', max_length=100), page: int = Query(default=1, ge=1, le=10000)):
    where = {}
    if target: where['lichChayId' if kind == 'reviews' else 'newsId'] = target
    if user: where['userId'] = user
    if rating and kind == 'reviews': where['rating'] = rating
    if q: where['content'] = {'$regex': re.escape(q), '$options': 'i'}
    col = collections()[kind]
    return {'items': [output(x) for x in col.find(where).sort([('createdAt', -1), ('_id', -1)]).skip((page-1)*10).limit(10)], 'total': col.count_documents(where), 'page': page, 'per_page': 10}

@app.post('/content/{kind}', status_code=201)
def content_create(kind: Kind, item: Content):
    data = item.model_dump(exclude_none=True)
    if not data['content'].strip(): raise HTTPException(422, 'Nội dung không được để trống.')
    data['content'] = data['content'].strip()
    required = ['lichChayId','tuyenId','rating'] if kind == 'reviews' else ['newsId']
    if any(k not in data for k in required): raise HTTPException(422, 'Thiếu dữ liệu nội dung.')
    allowed = ['userId', 'displayName', 'content'] + required
    data = {k: data[k] for k in allowed}
    data['createdAt'] = data['updatedAt'] = datetime.now(timezone.utc)
    try:
        data['_id'] = collections()[kind].insert_one(data).inserted_id
    except DuplicateKeyError:
        raise HTTPException(409, 'Bạn đã đánh giá chuyến này. Hãy sửa đánh giá hiện có.')
    return output(data)

@app.put('/content/{kind}/{identity}')
def content_update(kind: Kind, identity: str, item: Edit):
    if not item.content.strip(): raise HTTPException(422, 'Nội dung không được để trống.')
    data = {'content': item.content.strip(), 'updatedAt': datetime.now(timezone.utc)}
    if kind == 'reviews':
        if item.rating is None: raise HTTPException(422, 'Thiếu số sao.')
        data['rating'] = item.rating
    result = collections()[kind].find_one_and_update({'_id': object_id(identity), 'userId': item.actorId}, {'$set': data}, return_document=ReturnDocument.AFTER)
    if result is None: raise HTTPException(404, 'Không tìm thấy nội dung thuộc tài khoản của bạn.')
    return output(result)

@app.delete('/content/{kind}/{identity}')
def content_delete(kind: Kind, identity: str, actor: Actor):
    where = {'_id': object_id(identity)}
    if not actor.isAdmin: where['userId'] = actor.actorId
    if collections()[kind].delete_one(where).deleted_count == 0: raise HTTPException(404, 'Không tìm thấy nội dung hoặc bạn không có quyền xóa.')
    return {'ok': True}

@app.delete('/news/{news_id}/comments')
def purge_comments(news_id: int):
    return {'deleted': collections().news_comments.delete_many({'newsId': news_id}).deleted_count}

@app.get('/stats/reviews')
def review_stats(trip: int | None = Query(default=None, gt=0), group: Literal['lichChayId','tuyenId'] = 'lichChayId'):
    stages = [{'$match': {'lichChayId': trip}}] if trip else []
    stages += [{'$group': {'_id': '$'+group, 'count': {'$sum': 1}, 'average': {'$avg': '$rating'}}}, {'$sort': {'count': -1, 'average': -1}}, {'$limit': 100}]
    return {'items': [dict(targetId=x['_id'], count=x['count'], average=round(x['average'], 2)) for x in collections().reviews.aggregate(stages)]}

# Version, retrieval and write are atomic within Redis. A write uses its original version,
# so invalidation while MySQL is queried never populates the new cache generation.
GET_CACHE = """
local v=redis.call('GET',KEYS[1]); if not v then v=ARGV[1]; redis.call('SET',KEYS[1],v) end
return {v,redis.call('GET','trip_search:'..v..':'..ARGV[2]) or ''}
"""
class CacheWrite(BaseModel):
    version: str = Field(pattern=r'^[a-f0-9]{32}$')
    value: str = Field(max_length=2000000)

@app.get('/cache/{key}')
def cache_read(key: str):
    if not re.fullmatch(r'[a-f0-9]{64}', key): raise HTTPException(422, 'Invalid key')
    version, value = redis_db().eval(GET_CACHE, 1, 'trip_search:version', uuid.uuid4().hex, key)
    return {'version': version, 'value': value or None, 'ttl': redis_db().ttl(f'trip_search:{version}:{key}')}

@app.put('/cache/{key}')
def cache_write(key: str, item: CacheWrite):
    if not re.fullmatch(r'[a-f0-9]{64}', key): raise HTTPException(422, 'Invalid key')
    redis_db().setex(f'trip_search:{item.version}:{key}', 120, item.value)
    return {'ok': True}

@app.post('/cache-invalidate')
def cache_invalidate():
    redis_db().set('trip_search:version', uuid.uuid4().hex)
    return {'ok': True}

RECENT = """
redis.call('LREM',KEYS[1],0,ARGV[1]); redis.call('LPUSH',KEYS[1],ARGV[1]);
redis.call('LTRIM',KEYS[1],0,9); redis.call('EXPIRE',KEYS[1],604800); return 1
"""
class Recent(BaseModel):
    trip: int = Field(gt=0)

@app.post('/recent/{user_id}')
def recent_add(user_id: int, item: Recent):
    if user_id < 1: raise HTTPException(422, 'Invalid user')
    redis_db().eval(RECENT, 1, f'recent_trips:{user_id}', item.trip)
    return {'ok': True}

@app.get('/recent/{user_id}')
def recent_read(user_id: int):
    if user_id < 1: raise HTTPException(422, 'Invalid user')
    key = f'recent_trips:{user_id}'
    return {'ids': [int(x) for x in redis_db().lrange(key, 0, 9)], 'ttl': redis_db().ttl(key)}

class Event(BaseModel):
    user_id: int = Field(gt=0)
    action_type: str = Field(pattern=r'^[A-Z_]{2,40}$')
    target_id: str = Field(default='', max_length=80)
    description: str = Field(default='', max_length=300)

@app.post('/events', status_code=201)
def event_write(item: Event):
    now = datetime.now(timezone.utc)
    session = cql()
    statement = SimpleStatement('INSERT INTO vexe_logs.user_activity_logs (user_id,year_month,event_time,event_id,action_type,target_id,description) VALUES (%s,%s,%s,%s,%s,%s,%s)', consistency_level=ConsistencyLevel.ONE)
    session.execute(statement, (item.user_id, now.astimezone(ZoneInfo('Asia/Ho_Chi_Minh')).strftime('%Y-%m'), now, uuid.uuid4(), item.action_type, item.target_id, item.description))
    return {'ok': True}

@app.get('/events')
def events(user: int = Query(gt=0), month: str = Query(pattern=r'^\d{4}-(0[1-9]|1[0-2])$')):
    rows = cql().execute('SELECT * FROM vexe_logs.user_activity_logs WHERE user_id=%s AND year_month=%s LIMIT 200', (user, month))
    return {'items': [{'event_id': str(r.event_id), 'event_time': r.event_time.replace(tzinfo=timezone.utc).isoformat(), 'action_type': r.action_type, 'target_id': r.target_id, 'description': r.description} for r in rows]}


class NetworkRoute(BaseModel):
    id: int = Field(gt=0)
    from_key: str = Field(pattern=r'^[a-f0-9]{64}$')
    to_key: str = Field(pattern=r'^[a-f0-9]{64}$')
    from_name: str = Field(alias='from', min_length=1, max_length=100)
    to: str = Field(min_length=1, max_length=100)
    distance_km: float | None = Field(default=None, ge=0)
    duration_minutes: int | None = Field(default=None, ge=0)


class NetworkSnapshot(BaseModel):
    version: str = Field(pattern=r'^[a-f0-9]{64}$')
    routes: list[NetworkRoute] = Field(max_length=5000)


@app.get('/network/status')
def network_status():
    return arango_store.status()


@app.put('/network/sync')
def network_sync(snapshot: NetworkSnapshot):
    rows = [row.model_dump(by_alias=True) for row in snapshot.routes]
    if len({row['id'] for row in rows}) != len(rows) or any(row['from_key'] == row['to_key'] for row in rows):
        raise HTTPException(422, 'Mã tuyến trùng hoặc điểm đi trùng điểm đến.')
    return arango_store.synchronize(rows, snapshot.version)


@app.get('/network/paths')
def network_paths(source: str = Query(pattern=r'^[a-f0-9]{64}$'),
                  target: str = Query(pattern=r'^[a-f0-9]{64}$'),
                  max_legs: int = Query(default=2, ge=1, le=2)):
    if source == target:
        raise HTTPException(422, 'Điểm đi và điểm đến phải khác nhau.')
    return arango_store.paths(source, target, max_legs)


@app.get('/network/overview')
def network_overview():
    return arango_store.overview()
