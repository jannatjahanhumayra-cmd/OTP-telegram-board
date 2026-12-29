import os
import json
import time
import uuid
import threading
import requests
from datetime import datetime, timezone
from flask import Flask, request, jsonify

app = Flask(__name__)

API_KEY = os.environ.get("ADMIN_API_KEY", "")
DATA_FILE = os.environ.get("DATA_FILE", "sites.json")
DEFAULT_INTERVAL = int(os.environ.get("PING_INTERVAL_SECONDS", "300"))
REQUEST_TIMEOUT = int(os.environ.get("REQUEST_TIMEOUT_SECONDS", "30"))
MIN_INTERVAL = 30
HISTORY_LIMIT = 20

lock = threading.Lock()
state = {
    "settings": {"default_interval": DEFAULT_INTERVAL},
    "sites": {},
}


def now_str():
    return datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S UTC")


def new_site(url, name="", interval=None, enabled=True):
    return {
        "id": uuid.uuid4().hex[:10],
        "name": name or url,
        "url": url,
        "interval": interval or state["settings"]["default_interval"],
        "enabled": enabled,
        "next_run": 0,
        "last_ping": None,
        "code": None,
        "ok": None,
        "error": None,
        "history": [],
    }


def public_view(s):
    keys = ("id", "name", "url", "interval", "enabled", "last_ping", "code", "ok", "error", "history")
    return {k: s[k] for k in keys}


def load_state():
    if not os.path.exists(DATA_FILE):
        return
    with open(DATA_FILE, "r", encoding="utf-8") as f:
        data = json.load(f)
    with lock:
        state["settings"].update(data.get("settings", {}))
        for item in data.get("sites", []):
            s = new_site(item["url"], item.get("name", ""), item.get("interval"), item.get("enabled", True))
            s["id"] = item.get("id", s["id"])
            state["sites"][s["id"]] = s


def save_state():
    with lock:
        data = {
            "settings": dict(state["settings"]),
            "sites": [
                {"id": s["id"], "name": s["name"], "url": s["url"],
                 "interval": s["interval"], "enabled": s["enabled"]}
                for s in state["sites"].values()
            ],
        }
    tmp = DATA_FILE + ".tmp"
    with open(tmp, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
    os.replace(tmp, DATA_FILE)


def ping_once(site_id):
    with lock:
        s = state["sites"].get(site_id)
        if not s:
            return
        url = s["url"]

    ts = now_str()
    try:
        r = requests.get(url, timeout=REQUEST_TIMEOUT,
                         headers={"User-Agent": "keep-alive-pinger/2.0"})
        result = {"code": r.status_code, "ok": r.status_code < 400, "error": None}
    except Exception as e:
        result = {"code": None, "ok": False, "error": str(e)[:200]}

    result["last_ping"] = ts
    with lock:
        s = state["sites"].get(site_id)
        if s:
            s.update(result)
            s["history"].append({"time": ts, "code": result["code"], "ok": result["ok"]})
            s["history"] = s["history"][-HISTORY_LIMIT:]
    print(f"[{ts}] {url} -> {result['code'] or 'FAILED'}", flush=True)


def scheduler_loop():
    while True:
        now = time.time()
        due = []
        with lock:
            for s in state["sites"].values():
                if s["enabled"] and now >= s["next_run"]:
                    s["next_run"] = now + s["interval"]
                    due.append(s["id"])
        for sid in due:
            threading.Thread(target=ping_once, args=(sid,), daemon=True).start()
        time.sleep(1)


def authorized():
    return bool(API_KEY) and request.headers.get("X-API-Key") == API_KEY


def unauthorized():
    return jsonify({"error": "unauthorized"}), 401


def parse_interval(value, fallback):
    try:
        v = int(value)
    except (TypeError, ValueError):
        return None, "interval must be a number"
    if v < MIN_INTERVAL:
        return None, f"interval must be at least {MIN_INTERVAL} seconds"
    return v, None


def valid_url(url):
    return isinstance(url, str) and url.startswith(("http://", "https://"))


@app.after_request
def add_cors(resp):
    resp.headers["Access-Control-Allow-Origin"] = "*"
    resp.headers["Access-Control-Allow-Headers"] = "Content-Type, X-API-Key"
    resp.headers["Access-Control-Allow-Methods"] = "GET, POST, PATCH, DELETE, OPTIONS"
    return resp


@app.route("/")
def index():
    return jsonify({"status": "running", "sites": len(state["sites"])})


@app.route("/api/settings", methods=["GET"])
def get_settings():
    if not authorized():
        return unauthorized()
    with lock:
        return jsonify(dict(state["settings"]))


@app.route("/api/settings", methods=["PATCH"])
def update_settings():
    if not authorized():
        return unauthorized()
    body = request.get_json(silent=True) or {}
    if "default_interval" in body:
        v, err = parse_interval(body["default_interval"], None)
        if err:
            return jsonify({"error": err}), 400
        with lock:
            state["settings"]["default_interval"] = v
    save_state()
    with lock:
        return jsonify(dict(state["settings"]))


@app.route("/api/sites", methods=["GET"])
def list_sites():
    if not authorized():
        return unauthorized()
    with lock:
        return jsonify([public_view(s) for s in state["sites"].values()])


@app.route("/api/sites", methods=["POST"])
def add_site():
    if not authorized():
        return unauthorized()
    body = request.get_json(silent=True) or {}
    url = str(body.get("url", "")).strip()
    if not valid_url(url):
        return jsonify({"error": "URL must start with http:// or https://"}), 400
    with lock:
        if any(s["url"] == url for s in state["sites"].values()):
            return jsonify({"error": "this URL already exists"}), 409
    interval = body.get("interval")
    if interval is not None:
        interval, err = parse_interval(interval, None)
        if err:
            return jsonify({"error": err}), 400
    s = new_site(url, str(body.get("name", "")).strip(), interval, bool(body.get("enabled", True)))
    with lock:
        state["sites"][s["id"]] = s
    save_state()
    return jsonify(public_view(s)), 201


@app.route("/api/sites/<sid>", methods=["PATCH"])
def edit_site(sid):
    if not authorized():
        return unauthorized()
    body = request.get_json(silent=True) or {}
    with lock:
        s = state["sites"].get(sid)
        if not s:
            return jsonify({"error": "site not found"}), 404

    if "url" in body:
        url = str(body["url"]).strip()
        if not valid_url(url):
            return jsonify({"error": "URL must start with http:// or https://"}), 400
        with lock:
            s["url"] = url
            s["next_run"] = 0
    if "name" in body:
        with lock:
            s["name"] = str(body["name"]).strip() or s["url"]
    if "interval" in body:
        v, err = parse_interval(body["interval"], None)
        if err:
            return jsonify({"error": err}), 400
        with lock:
            s["interval"] = v
            s["next_run"] = time.time() + v
    if "enabled" in body:
        with lock:
            s["enabled"] = bool(body["enabled"])
            if s["enabled"]:
                s["next_run"] = 0

    save_state()
    with lock:
        return jsonify(public_view(s))


@app.route("/api/sites/<sid>", methods=["DELETE"])
def delete_site(sid):
    if not authorized():
        return unauthorized()
    with lock:
        existed = state["sites"].pop(sid, None) is not None
    if not existed:
        return jsonify({"error": "site not found"}), 404
    save_state()
    return jsonify({"deleted": sid})


@app.route("/api/sites/<sid>/ping", methods=["POST"])
def ping_now(sid):
    if not authorized():
        return unauthorized()
    with lock:
        if sid not in state["sites"]:
            return jsonify({"error": "site not found"}), 404
    threading.Thread(target=ping_once, args=(sid,), daemon=True).start()
    return jsonify({"pinging": sid})


load_state()
threading.Thread(target=scheduler_loop, daemon=True).start()

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=int(os.environ.get("PORT", 10000)))