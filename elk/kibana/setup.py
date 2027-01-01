"""Buat data view, 5 visualisasi, dashboard, dan 1 alert. Jalankan: python elk/kibana/setup.py"""
import json, urllib.request, urllib.error

K = "http://localhost:5601"

def call(path, body):
    req = urllib.request.Request(K + path, json.dumps(body).encode(),
                                 {"kbn-xsrf": "true", "Content-Type": "application/json"})
    try:
        urllib.request.urlopen(req).read()
        print("OK   ", path)
    except urllib.error.HTTPError as e:
        print("GAGAL", path, e.code, e.read().decode()[:300])

def save(kind, ident, attrs, refs=()):
    call(f"/api/saved_objects/{kind}/{ident}?overwrite=true", {"attributes": attrs, "references": list(refs)})

for ident, title in (("nginx", "nginx-logs-*"), ("semua", "nginx-logs-*,app-logs-*")):
    save("index-pattern", ident, {"title": title, "timeFieldName": "@timestamp"})

count = {"id": "1", "type": "count", "schema": "metric", "params": {}}

def terms(field, size, schema):
    return {"id": "2", "type": "terms", "schema": schema,
            "params": {"field": field, "size": size, "order": "desc", "orderBy": "1"}}

def vis(ident, title, kind, aggs, view="nginx", query=""):
    source = {"query": {"language": "kuery", "query": query}, "filter": [],
              "indexRefName": "kibanaSavedObjectMeta.searchSourceJSON.index"}
    save("visualization", ident, {
        "title": title, "uiStateJSON": "{}",
        "visState": json.dumps({"title": title, "type": kind, "aggs": aggs, "params": {"type": kind}}),
        "kibanaSavedObjectMeta": {"searchSourceJSON": json.dumps(source)},
    }, [{"name": source["indexRefName"], "type": "index-pattern", "id": view}])

vis("status", "Distribusi HTTP status code", "pie", [count, terms("status_code", 10, "segment")])
vis("rpm", "Request per menit", "line", [count, {"id": "2", "type": "date_histogram", "schema": "segment",
    "params": {"field": "@timestamp", "fixed_interval": "1m", "interval": "1m", "min_doc_count": 0}}])
vis("url", "Top 10 URL", "histogram", [count, terms("url.keyword", 10, "segment")])

def bucket(i, typ, params):
    return {"id": i, "type": typ, "schema": "bucket", "params": params}

vis("error", "Log ERROR dan WARN", "table", [count,
    bucket("2", "date_histogram", {"field": "@timestamp", "interval": "1s", "fixed_interval": "1s", "min_doc_count": 1}),
    bucket("3", "terms", {"field": "level.keyword", "size": 5, "orderBy": "1", "order": "desc"}),
    bucket("4", "terms", {"field": "message.keyword", "size": 5, "orderBy": "1", "order": "desc"})],
    view="semua", query="level: ERROR or level: WARN")
vis("total", "Total request 24 jam", "metric", [count])

ids = ["status", "rpm", "url", "error", "total"]
panels = [{"type": "visualization", "panelIndex": str(i), "panelRefName": f"panel_{i}", "embeddableConfig": {},
           "gridData": {"x": (i % 2) * 24, "y": (i // 2) * 15, "w": 24, "h": 15, "i": str(i)}}
          for i in range(len(ids))]
save("dashboard", "lelangsisa", {
    "title": "LelangSisa Logs", "panelsJSON": json.dumps(panels), "timeRestore": True,
    "timeFrom": "now-24h", "timeTo": "now", "kibanaSavedObjectMeta": {"searchSourceJSON": "{}"},
}, [{"name": f"panel_{i}", "type": "visualization", "id": v} for i, v in enumerate(ids)])

call("/api/alerting/rule", {
    "name": "Error log lebih dari 10 dalam 5 menit", "rule_type_id": ".es-query", "consumer": "alerts",
    "schedule": {"interval": "1m"},
    "params": {"searchType": "esQuery", "index": ["nginx-logs-*", "app-logs-*"], "timeField": "@timestamp",
               "esQuery": json.dumps({"query": {"match": {"level": "ERROR"}}}), "size": 10,
               "threshold": [10], "thresholdComparator": ">", "timeWindowSize": 5, "timeWindowUnit": "m"},
    "actions": [{"group": "query matched", "id": "server-log",
                 "params": {"level": "error", "message": "ALERT: error log > 10 dalam 5 menit"},
                 "frequency": {"summary": False, "notify_when": "onActionGroupChange"}}],
})
