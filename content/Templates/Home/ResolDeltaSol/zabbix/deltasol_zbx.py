#!/usr/bin/env python3
import argparse
import datetime as dt
import glob
import json
import os
import subprocess
import sys


DEFAULT_LOG_DIR = "/opt/deltasol/logs"
SERVICE_NAME = "deltasol-vbus-logger.service"


def load_latest_record(log_dir):
    paths = sorted(glob.glob(os.path.join(log_dir, "vbus-values-*.jsonl")))
    for path in reversed(paths):
        try:
            with open(path, "rb") as handle:
                handle.seek(0, os.SEEK_END)
                pos = handle.tell()
                if pos == 0:
                    continue
                buf = bytearray()
                while pos > 0:
                    step = min(4096, pos)
                    pos -= step
                    handle.seek(pos)
                    chunk = handle.read(step)
                    buf[:0] = chunk
                    lines = bytes(buf).splitlines()
                    if len(lines) > 1 or pos == 0:
                        for line in reversed(lines):
                            if line.strip():
                                return json.loads(line)
        except (OSError, json.JSONDecodeError):
            continue
    raise SystemExit("No DeltaSol values found")


def zbx_lld(items):
    return json.dumps({"data": items}, ensure_ascii=False, separators=(",", ":"))


def is_number(value):
    return isinstance(value, (int, float)) and not isinstance(value, bool)


def metric_map(record):
    result = {}
    for value in record.get("values", []):
        key = value.get("key")
        if key:
            result[key] = value
    return result


def discovery(log_dir, kind):
    record = load_latest_record(log_dir)
    items = []
    for key, value in sorted(metric_map(record).items()):
        metric_value = value.get("value")
        if kind == "numeric":
            include = is_number(metric_value) or isinstance(metric_value, bool)
        elif kind == "text":
            include = isinstance(metric_value, str)
        else:
            include = True
        if not include:
            continue
        items.append({
            "{#KEY}": key,
            "{#NAME}": value.get("name") or key,
            "{#UNIT}": value.get("unit") or "",
            "{#COMMON_USAGE}": value.get("common_usage") or "",
            "{#SOURCE_NAME}": record.get("source_name") or "",
        })
    print(zbx_lld(items))


def metric(log_dir, key):
    record = load_latest_record(log_dir)
    values = metric_map(record)
    if key not in values:
        raise SystemExit(f"Unknown DeltaSol metric: {key}")
    value = values[key].get("value")
    if isinstance(value, bool):
        print(1 if value else 0)
    else:
        print(value)


def latest(log_dir):
    print(json.dumps(load_latest_record(log_dir), ensure_ascii=False, separators=(",", ":")))


def age(log_dir):
    record = load_latest_record(log_dir)
    ts = record.get("ts")
    if not ts:
        raise SystemExit("Latest DeltaSol record has no timestamp")
    when = dt.datetime.fromisoformat(ts)
    now = dt.datetime.now(dt.timezone.utc)
    print(max(0, int((now - when).total_seconds())))


def service_active():
    proc = subprocess.run(
        ["systemctl", "is-active", "--quiet", SERVICE_NAME],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        check=False,
    )
    print(1 if proc.returncode == 0 else 0)


def parse_args(argv):
    parser = argparse.ArgumentParser(description="DeltaSol Zabbix helper")
    parser.add_argument("--log-dir", default=DEFAULT_LOG_DIR)
    sub = parser.add_subparsers(dest="command", required=True)

    discovery_parser = sub.add_parser("discovery")
    discovery_parser.add_argument("kind", choices=("all", "numeric", "text"))

    metric_parser = sub.add_parser("metric")
    metric_parser.add_argument("key")

    sub.add_parser("latest")
    sub.add_parser("age")
    sub.add_parser("service-active")
    return parser.parse_args(argv)


def main(argv):
    args = parse_args(argv)
    if args.command == "discovery":
        discovery(args.log_dir, args.kind)
    elif args.command == "metric":
        metric(args.log_dir, args.key)
    elif args.command == "latest":
        latest(args.log_dir)
    elif args.command == "age":
        age(args.log_dir)
    elif args.command == "service-active":
        service_active()
    return 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv[1:]))
