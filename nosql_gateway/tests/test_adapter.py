import sys
from pathlib import Path
from unittest.mock import Mock
from datetime import datetime
import pytest
import mongomock
import fakeredis
from fastapi.testclient import TestClient
sys.path.insert(0,str(Path(__file__).parents[1]))
import main

@pytest.fixture
def client(monkeypatch):
    monkeypatch.setenv('NOSQL_TOKEN','secret')
    db=mongomock.MongoClient(tz_aware=True).vexe_nosql
    redis=fakeredis.FakeRedis(decode_responses=True)
    monkeypatch.setattr(main,'mongo',lambda:db)
    monkeypatch.setattr(main,'redis_db',lambda:redis)
    monkeypatch.setattr(main,'_indexes_ready',False)
    return TestClient(main.app,headers={'X-NoSQL-Token':'secret'})

def review(user=1,trip=1):
    return dict(userId=user,lichChayId=trip,tuyenId=1,displayName='Khách',rating=5,content='Tốt')

def test_adapter_rejects_missing_or_wrong_token(client):
    assert client.get('/health',headers={'X-NoSQL-Token':''}).status_code==401
    assert client.get('/health',headers={'X-NoSQL-Token':'wrong'}).status_code==401

def test_mongo_crud_owner_duplicate_and_stats(client):
    created=client.post('/content/reviews',json=review())
    assert created.status_code==201
    identity=created.json()['id']
    assert client.post('/content/reviews',json=review()).status_code==409
    assert client.put('/content/reviews/'+identity,json={'actorId':2,'rating':1,'content':'Sai quyền'}).status_code==404
    assert client.put('/content/reviews/'+identity,json={'actorId':1,'rating':4,'content':'Đã sửa'}).status_code==200
    client.post('/content/reviews',json=review(2))
    stats=client.get('/stats/reviews?trip=1').json()['items'][0]
    assert stats['count']==2 and stats['average']==4.5
    assert client.request('DELETE','/content/reviews/'+identity,json={'actorId':2}).status_code==404
    assert client.request('DELETE','/content/reviews/'+identity,json={'actorId':9,'isAdmin':True}).status_code==200

def test_comment_filters_safe_regex_and_parent_cleanup(client):
    for text in ['Đầu tiên','[abc]','Cuối cùng']:
        assert client.post('/content/news_comments',json={'userId':1,'newsId':7,'displayName':'Khách','content':text}).status_code==201
    assert client.get('/content/news_comments?target=7&q=%5Babc%5D').json()['total']==1
    assert client.get('/content/news_comments?target=8').json()['total']==0
    assert client.delete('/news/7/comments').json()['deleted']==3

def test_invalid_input_rejected(client):
    for data in [review()|{'rating':6},review()|{'userId':0},review()|{'content':'   '}]:
        assert client.post('/content/reviews',json=data).status_code==422
    assert client.get('/content/reviews?rating=9').status_code==422
    assert client.get('/events?user=1&month=2026-13').status_code==422
    assert client.get('/cache/not-a-hash').status_code==422

def test_redis_versioning_ttl_and_inflight_stale_write(client):
    key='a'*64
    first=client.get('/cache/'+key).json()
    assert first['value'] is None
    assert client.put('/cache/'+key,json={'version':first['version'],'value':'old'}).status_code==200
    loaded=client.get('/cache/'+key).json()
    assert loaded['value']=='old' and 0<loaded['ttl']<=120
    client.post('/cache-invalidate')
    # The old SQL request completes after invalidation; it must not populate the new epoch.
    client.put('/cache/'+key,json={'version':first['version'],'value':'late old'})
    fresh=client.get('/cache/'+key).json()
    assert fresh['version']!=first['version'] and fresh['value'] is None

def test_recent_dedup_order_limit_ttl_and_isolation(client):
    for trip in range(1,13): client.post('/recent/1',json={'trip':trip})
    client.post('/recent/1',json={'trip':5})
    result=client.get('/recent/1').json()
    assert result['ids'][0]==5 and len(result['ids'])==10 and len(set(result['ids']))==10
    assert 0<result['ttl']<=604800
    assert client.get('/recent/2').json()['ids']==[]

def test_cassandra_partition_and_parameterized_query(client,monkeypatch):
    session=Mock()
    session.execute.return_value=[]
    monkeypatch.setattr(main,'cql',lambda:session)
    result=client.post('/events',json={'user_id':3,'action_type':'PAYMENT','target_id':'7'})
    assert result.status_code==201
    args=session.execute.call_args.args
    assert args[1][0]==3 and len(args[1][1])==7 and args[1][4]=='PAYMENT'
    result=client.get('/events?user=3&month=2026-10')
    assert result.status_code==200
    query,params=session.execute.call_args.args
    assert params==(3,'2026-10') and 'ALLOW FILTERING' not in query

def test_backup_restore_preserves_document_types_recent_ttl_and_events(client,monkeypatch,tmp_path):
    import maintenance
    from types import SimpleNamespace
    server=fakeredis.FakeServer()
    text=fakeredis.FakeRedis(server=server,decode_responses=True)
    binary=fakeredis.FakeRedis(server=server,decode_responses=False)
    monkeypatch.setattr(main,'redis_db',lambda:text)
    monkeypatch.setattr(maintenance,'binary_redis',lambda:binary)
    session=Mock()
    session.execute.return_value=[SimpleNamespace(user_id=1,year_month='2026-10',event_time=datetime(2026,10,17),event_id=__import__('uuid').uuid4(),action_type='LOGIN',target_id='',description='')]
    monkeypatch.setattr(maintenance,'cql',lambda:session)
    client.post('/content/reviews',json=review())
    client.post('/content/news_comments',json={'userId':1,'newsId':7,'displayName':'Khách','content':'Thử'})
    client.post('/recent/1',json={'trip':4})
    graph = {'places': [{'_key': 'a', 'name': 'A'}], 'network_meta': [{'version': 'old'}]}
    monkeypatch.setattr(maintenance.arango_store, 'export_snapshot', lambda: graph)
    restored = []
    monkeypatch.setattr(maintenance.arango_store, 'replace_snapshot', lambda value: restored.append(value))
    maintenance.backup(tmp_path)
    original_id=main.collections().reviews.find_one()['_id']
    main.collections().reviews.delete_many({})
    text.flushdb()
    maintenance.restore(tmp_path)
    assert main.collections().reviews.find_one()['_id']==original_id
    assert text.lrange('recent_trips:1',0,9)==['4']
    assert 0<text.ttl('recent_trips:1')<=604800
    assert session.execute.call_args.args[1][0]==1
    assert restored[0]['places'] == graph['places']
    assert restored[0]['network_meta'] == []


def test_network_requires_authentication_and_valid_snapshot(client, monkeypatch):
    assert client.get('/network/status', headers={'X-NoSQL-Token': ''}).status_code == 401
    called = []
    monkeypatch.setattr(main.arango_store, 'synchronize', lambda routes, version: called.append((routes, version)) or {'routes': len(routes), 'version': version})
    route = {'id': 1, 'from': 'A', 'to': 'B', 'from_key': 'a'*64, 'to_key': 'b'*64}
    payload = {'version': 'c'*64, 'routes': [route]}
    assert client.put('/network/sync', json=payload).status_code == 200
    assert called[0][0][0]['from'] == 'A'
    assert client.put('/network/sync', json=payload | {'routes': [route, route]}).status_code == 422
    assert client.put('/network/sync', json=payload | {'routes': [route | {'to_key': 'a'*64}]}).status_code == 422
    assert client.get('/network/paths?source=bad&target=bad').status_code == 422
    assert client.get('/network/paths', params={'source': 'a'*64, 'target': 'a'*64}).status_code == 422


def test_network_paths_bind_parameters_and_limit_transfers(client, monkeypatch):
    monkeypatch.setattr(main.arango_store, 'ensure_schema', lambda: None)
    calls = []
    def query(aql, bind):
        calls.append((aql, bind))
        return [{'version': 'v1', 'items': [{'routeIds': [7, 8], 'places': ['A', 'B', 'C']}]}]
    monkeypatch.setattr(main.arango_store, 'query', query)
    response = client.get('/network/paths', params={'source':'a'*64, 'target':'b'*64, 'max_legs':2})
    assert response.json()['items'][0]['routeIds'] == [7, 8]
    assert calls[0][1] == {'source':'places/'+'a'*64, 'target':'places/'+'b'*64, 'maxLegs':2}
    assert "uniqueVertices: 'path'" in calls[0][0]
    assert client.get('/network/paths', params={'source':'a'*64, 'target':'b'*64, 'max_legs':3}).status_code == 422


def test_failed_snapshot_rolls_back_without_partial_publication(monkeypatch):
    import arango_store as store
    monkeypatch.setattr(store, 'ensure_schema', lambda: None)
    calls = []
    def request(method, path, data=None, transaction=None, **kwargs):
        calls.append((method, path))
        if path == '/_api/transaction/begin': return {'result': {'id': 'tx'}}
        if path.startswith('/_api/document/'): return [{'error': True}]
        return {}
    monkeypatch.setattr(store, 'request', request)
    monkeypatch.setattr(store, 'query', lambda *args: [])
    with pytest.raises(store.ArangoUnavailable):
        store.replace_snapshot({'places': [{'_key': 'a'}]})
    assert ('DELETE', '/_api/transaction/tx') in calls
    assert ('PUT', '/_api/transaction/tx') not in calls


def test_graph_outage_returns_503_without_exposing_credentials(client, monkeypatch):
    def unavailable(): raise main.arango_store.ArangoUnavailable('private connection details')
    monkeypatch.setattr(main.arango_store, 'status', unavailable)
    response = client.get('/network/status')
    assert response.status_code == 503
    assert 'private connection' not in response.text
