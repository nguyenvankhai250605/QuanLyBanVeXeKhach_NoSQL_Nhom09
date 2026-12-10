"""Derived route graph. MySQL remains authoritative for schedules and tickets."""
import base64
import json
import os
import re
import threading
from urllib.error import HTTPError, URLError
from urllib.parse import quote
from urllib.request import Request, urlopen


class ArangoUnavailable(RuntimeError):
    pass


COLLECTIONS = {"places": 2, "routes": 2, "connections": 3,
               "departs": 3, "arrives": 3, "network_meta": 2}
_lock = threading.RLock()
_ready = False


def request(method, path, data=None, transaction=None, system=False):
    database = "_system" if system else os.getenv("ARANGO_DATABASE", "vexe_network")
    base = os.getenv("ARANGO_URL", "http://arango:8529").rstrip("/")
    token = base64.b64encode((os.getenv("ARANGO_USER", "root") + ":" +
                              os.getenv("ARANGO_PASSWORD", "")).encode()).decode()
    headers = {"Authorization": "Basic " + token, "Content-Type": "application/json"}
    if transaction:
        headers["x-arango-trx-id"] = transaction
    body = None if data is None else json.dumps(data, ensure_ascii=False).encode()
    req = Request(base + "/_db/" + quote(database, safe="") + path,
                  data=body, headers=headers, method=method)
    try:
        with urlopen(req, timeout=6) as response:
            result = json.load(response)
        if isinstance(result, dict) and result.get("error"):
            raise ArangoUnavailable("ArangoDB operation failed")
        return result
    except HTTPError as exc:
        # Keep vendor responses and connection credentials out of client errors.
        raise ArangoUnavailable(f"ArangoDB HTTP {exc.code}") from exc
    except (URLError, TimeoutError, OSError, ValueError) as exc:
        raise ArangoUnavailable("ArangoDB connection unavailable") from exc


def ensure_schema():
    global _ready
    with _lock:
        if _ready:
            return
        databases = request("GET", "/_api/database/user", system=True)["result"]
        name = os.getenv("ARANGO_DATABASE", "vexe_network")
        if name not in databases:
            request("POST", "/_api/database", {"name": name}, system=True)
        existing = {x["name"] for x in request("GET", "/_api/collection")['result']}
        for name, kind in COLLECTIONS.items():
            if name not in existing:
                request("POST", "/_api/collection", {"name": name, "type": kind})
        graphs = request("GET", "/_api/gharial")["graphs"]
        if not any(x["_key"] == "route_network" for x in graphs):
            request("POST", "/_api/gharial", {
                "name": "route_network", "edgeDefinitions": [
                    {"collection": "connections", "from": ["places"], "to": ["places"]},
                    {"collection": "departs", "from": ["places"], "to": ["routes"]},
                    {"collection": "arrives", "from": ["routes"], "to": ["places"]}]})
        _ready = True


def query(aql, bind=None, transaction=None):
    cursor = request("POST", "/_api/cursor", {
        "query": aql, "bindVars": bind or {}, "batchSize": 1000,
        "options": {"maxRuntime": 4}}, transaction)
    result = cursor["result"]
    try:
        while cursor.get("hasMore"):
            cursor = request("POST", "/_api/cursor/" + quote(cursor["id"], safe=""),
                             transaction=transaction)
            result.extend(cursor["result"])
    finally:
        if cursor.get("hasMore") and cursor.get("id"):
            try:
                request("DELETE", "/_api/cursor/" + quote(cursor["id"], safe=""),
                        transaction=transaction)
            except ArangoUnavailable:
                pass
    return result


def documents(routes, version):
    """Use explicit stable keys supplied by Laravel; never interpolate AQL values."""
    output = {name: [] for name in COLLECTIONS}
    places = {}
    for route in routes:
        source, target, key = route["from_key"], route["to_key"], str(route["id"])
        places[source] = {"_key": source, "name": route["from"]}
        places[target] = {"_key": target, "name": route["to"]}
        output["routes"].append({"_key": key, "routeId": route["id"],
                                 "name": route["from"] + " → " + route["to"]})
        output["connections"].append({"_key": key, "_from": "places/" + source,
            "_to": "places/" + target, "routeId": route["id"],
            "distanceKm": route.get("distance_km"),
            "durationMinutes": route.get("duration_minutes")})
        output["departs"].append({"_key": key, "_from": "places/" + source,
                                   "_to": "routes/" + key})
        output["arrives"].append({"_key": key, "_from": "routes/" + key,
                                   "_to": "places/" + target})
    output["places"] = list(places.values())
    output["network_meta"] = [{"_key": "source", "version": version}]
    return output


def replace_snapshot(snapshot):
    ensure_schema()
    with _lock:
        transaction = request("POST", "/_api/transaction/begin", {
            "collections": {"write": list(COLLECTIONS)},
            "options": {"allowImplicit": False}})["result"]["id"]
        try:
            for name in COLLECTIONS:
                query("FOR d IN @@collection REMOVE d IN @@collection",
                      {"@collection": name}, transaction)
            for name in COLLECTIONS:
                for start in range(0, len(snapshot.get(name, [])), 500):
                    result = request("POST", "/_api/document/" + name,
                        snapshot[name][start:start + 500], transaction)
                    # Bulk document API returns a list with individual errors.
                    if isinstance(result, list) and any(x.get("error") for x in result):
                        raise ArangoUnavailable("ArangoDB bulk write failed")
            request("PUT", "/_api/transaction/" + transaction)
        except Exception:
            try:
                request("DELETE", "/_api/transaction/" + transaction)
            except ArangoUnavailable:
                pass
            raise


def synchronize(routes, version):
    replace_snapshot(documents(routes, version))
    return {"routes": len(routes), "version": version}


def status():
    ensure_schema()
    return query("""RETURN {version: DOCUMENT('network_meta/source').version,
        places: LENGTH(places), routes: LENGTH(routes), connections: LENGTH(connections)}""")[0]


def paths(source, target, max_legs=2):
    ensure_schema()
    rows = query("""LET sourceVersion = DOCUMENT('network_meta/source').version
        LET paths = (
            FOR v, e, p IN 1..2 OUTBOUND @source connections
                OPTIONS {uniqueVertices: 'path', uniqueEdges: 'path'}
                FILTER v._id == @target AND LENGTH(p.edges) <= @maxLegs
                SORT LENGTH(p.edges), p.edges[*].routeId
                LIMIT 20
                RETURN {routeIds: p.edges[*].routeId, places: p.vertices[*].name}
        )
        RETURN {version: sourceVersion, items: paths}""", {
            "source": "places/" + source, "target": "places/" + target,
            "maxLegs": max_legs})
    return rows[0]


def overview():
    ensure_schema()
    return query("""LET vertices = (FOR p IN places SORT p.name LIMIT 40 RETURN p)
        LET keys = vertices[*]._id
        RETURN {version: DOCUMENT('network_meta/source').version,
            places: vertices,
            connections: (FOR e IN connections FILTER e._from IN keys AND e._to IN keys
                SORT e.routeId LIMIT 100 RETURN e)}""")[0]


def export_snapshot():
    ensure_schema()
    # A read transaction keeps all related graph collections at one snapshot.
    names = list(COLLECTIONS)
    aql = "RETURN {" + ",".join(name + ": (FOR d IN " + name +
        " RETURN UNSET(d, '_id', '_rev'))" for name in names) + "}"
    return query(aql)[0]
