"""Offline NoSQL export/import for local demo. Stop writes before taking a snapshot."""
import os
import argparse
import base64
import json
import time
import uuid
from datetime import datetime, timezone
from pathlib import Path
from bson import json_util
from main import collections, redis_db, cql
import arango_store


def binary_redis():
    from redis import Redis
    return Redis.from_url(os.getenv('REDIS_URL','redis://redis:6379/0'),decode_responses=False,socket_connect_timeout=1,socket_timeout=2)

def backup(directory):
    directory=Path(directory); directory.mkdir(parents=True,exist_ok=True)
    db=collections()
    for kind in ['reviews','news_comments']:
        (directory/(kind+'.json')).write_text(json_util.dumps(list(db[kind].find({})),ensure_ascii=False,indent=2),encoding='utf-8')
    binary=binary_redis()
    keys=[]
    for pattern in ['trip_search:*','recent_trips:*']:
        for key in binary.scan_iter(match=pattern,count=100):
            payload=binary.dump(key); ttl=binary.pttl(key)
            if payload is not None and ttl != -2:
                keys.append({'key':key.decode(),'dump':base64.b64encode(payload).decode(),'pttl':ttl})
    (directory/'redis.json').write_text(json.dumps({'time':time.time(),'keys':keys},indent=2),encoding='utf-8')
    rows=[]
    for x in cql().execute('SELECT * FROM vexe_logs.user_activity_logs'):
        rows.append({'user_id':x.user_id,'year_month':x.year_month,'event_time':x.event_time.replace(tzinfo=timezone.utc).isoformat(),'event_id':str(x.event_id),'action_type':x.action_type,'target_id':x.target_id,'description':x.description})
    (directory/'cassandra.json').write_text(json.dumps(rows,ensure_ascii=False,indent=2),encoding='utf-8')
    (directory/'arango.json').write_text(json.dumps(arango_store.export_snapshot(), ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'reviews':db.reviews.count_documents({}),'news_comments':db.news_comments.count_documents({}),'redis_keys':len(keys),'cassandra_events':len(rows)}))


def restore(directory):
    directory=Path(directory)
    db=collections()
    for kind in ['reviews','news_comments']:
        for row in json_util.loads((directory/(kind+'.json')).read_text(encoding='utf-8')):
            db[kind].replace_one({'_id':row['_id']},row,upsert=True)
    r=binary_redis()
    snapshot=json.loads((directory/'redis.json').read_text(encoding='utf-8'))
    elapsed=max(0,int((time.time()-snapshot['time'])*1000))
    # Search cache is derived; always create a fresh generation rather than restoring stale results.
    for row in snapshot['keys']:
        if not row['key'].startswith('recent_trips:'): continue
        ttl=row['pttl']-elapsed if row['pttl']>=0 else 0
        if row['pttl']>=0 and ttl<=0: continue
        r.restore(row['key'],ttl,base64.b64decode(row['dump']),replace=True)
    r.set('trip_search:version',uuid.uuid4().hex)
    for row in json.loads((directory/'cassandra.json').read_text(encoding='utf-8')):
        cql().execute('INSERT INTO vexe_logs.user_activity_logs (user_id,year_month,event_time,event_id,action_type,target_id,description) VALUES (%s,%s,%s,%s,%s,%s,%s)',(row['user_id'],row['year_month'],datetime.fromisoformat(row['event_time']),uuid.UUID(row['event_id']),row['action_type'],row['target_id'],row['description']))
    graph_file = directory/'arango.json'
    if graph_file.exists():
        graph = json.loads(graph_file.read_text(encoding='utf-8'))
        graph['network_meta'] = []  # Force revalidation against authoritative SQL.
        arango_store.replace_snapshot(graph)
    print('Restored snapshot by upsert; existing rows not in snapshot were retained. Search cache was invalidated; expired recent lists were not revived.')

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation',choices=['backup','restore']);parser.add_argument('directory')
    args=parser.parse_args()
    (backup if args.operation=='backup' else restore)(args.directory)
