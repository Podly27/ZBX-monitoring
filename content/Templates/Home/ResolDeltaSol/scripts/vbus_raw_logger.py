#!/usr/bin/env python3
import argparse
import datetime as dt
import glob
import errno
import json
import os
import select
import signal
import sys
import termios
import time
import unicodedata
import xml.etree.ElementTree as ET


DEFAULT_PORT = "/dev/ttyUSB0"
DEFAULT_SPEC_GLOB = "/opt/deltasol/ServiceCenterFull/eclipse/plugins/de.resol.servicecenter.vbus.*_2.0.0/VBusSpecification*.xml"
MAX_BUFFER_SIZE = 8192
MAX_FRAME_COUNT = 64


BAUD_RATES = {
    1200: termios.B1200,
    2400: termios.B2400,
    4800: termios.B4800,
    9600: termios.B9600,
    19200: termios.B19200,
    38400: termios.B38400,
    57600: termios.B57600,
    115200: termios.B115200,
}


running = True


def stop(_signum, _frame):
    global running
    running = False


def utc_now():
    return dt.datetime.now(dt.timezone.utc)


def date_slug(now):
    return now.astimezone().strftime("%Y-%m-%d")


def timestamp(now):
    return now.isoformat(timespec="milliseconds")


def configure_serial(fd, baud):
    attrs = termios.tcgetattr(fd)

    iflag, oflag, cflag, lflag, ispeed, ospeed, cc = attrs

    iflag = 0
    oflag = 0
    lflag = 0

    cflag &= ~(termios.CSIZE | termios.PARENB | termios.CSTOPB | termios.CRTSCTS)
    cflag |= termios.CS8 | termios.CREAD | termios.CLOCAL

    cc[termios.VMIN] = 0
    cc[termios.VTIME] = 10

    speed = BAUD_RATES.get(baud)
    if speed is None:
        raise ValueError(f"Unsupported baud rate: {baud}")

    termios.tcsetattr(fd, termios.TCSANOW, [iflag, oflag, cflag, lflag, speed, speed, cc])
    termios.tcflush(fd, termios.TCIFLUSH)


def parse_int(text, default=0):
    if text is None:
        return default
    text = text.strip()
    if not text:
        return default
    return int(text, 0)


def parse_float(text, default=1.0):
    if text is None:
        return default
    text = text.strip()
    if not text:
        return default
    return float(text.replace(",", "."))


def child_text(node, name, default=None):
    child = node.find(name)
    return child.text if child is not None else default


def localized_name(node):
    names = node.findall("name")
    if not names:
        return None
    for name in names:
        if name.get("lang") == "en" and name.text:
            return name.text.strip()
    return names[0].text.strip() if names[0].text else None


def metric_key(name):
    result = []
    normalized = unicodedata.normalize("NFKD", name or "value")
    ascii_name = normalized.encode("ascii", "ignore").decode("ascii")
    for char in ascii_name.lower():
        if char.isalnum():
            result.append(char)
        elif result and result[-1] != "_":
            result.append("_")
    key = "".join(result).strip("_")
    return key or "value"


def packet_matches(packet_spec, destination, source, command):
    dest_mask = packet_spec.get("destination_mask", 0xffff)
    source_mask = packet_spec.get("source_mask", 0xffff)
    command_mask = packet_spec.get("command_mask", 0xffff)
    return (
        (destination & dest_mask) == (packet_spec["destination"] & dest_mask)
        and (source & source_mask) == (packet_spec["source"] & source_mask)
        and (command & command_mask) == (packet_spec["command"] & command_mask)
    )


def load_device_names(spec_paths):
    names = {}
    for path in spec_paths:
        try:
            root = ET.parse(path).getroot()
        except ET.ParseError:
            continue
        for device in root.findall("device"):
            address = parse_int(child_text(device, "address"), None)
            name = localized_name(device)
            if address is not None and name:
                names[address] = name
    return names


def parse_field(node):
    nested_fields = [parse_field(child) for child in node.findall("field")]
    return {
        "name": localized_name(node),
        "key": metric_key(localized_name(node)),
        "common_usage": node.get("commonUsage"),
        "offset": parse_int(child_text(node, "offset"), 0),
        "bit_pos": parse_int(child_text(node, "bitPos"), 0),
        "bit_size": parse_int(child_text(node, "bitSize"), 0),
        "factor": parse_float(child_text(node, "factor"), 1.0),
        "unit": (child_text(node, "unit", "") or "").strip(),
        "format": child_text(node, "format"),
        "fields": nested_fields,
    }


def load_specs(spec_glob):
    spec_paths = sorted(glob.glob(spec_glob))
    device_names = load_device_names(spec_paths)
    packets = []

    for path in spec_paths:
        try:
            root = ET.parse(path).getroot()
        except ET.ParseError:
            continue
        for packet in root.findall("packet"):
            source = parse_int(child_text(packet, "source"), None)
            destination = parse_int(child_text(packet, "destination"), None)
            command = parse_int(child_text(packet, "command"), None)
            if source is None or destination is None or command is None:
                continue
            fields = [parse_field(field) for field in packet.findall("field")]
            packets.append({
                "source": source,
                "source_mask": parse_int(child_text(packet, "sourceMask"), 0xffff),
                "destination": destination,
                "destination_mask": parse_int(child_text(packet, "destinationMask"), 0xffff),
                "command": command,
                "command_mask": parse_int(child_text(packet, "commandMask"), 0xffff),
                "fields": fields,
                "spec_file": path,
            })

    return {
        "paths": spec_paths,
        "device_names": device_names,
        "packets": packets,
    }


def checksum(data):
    return (0x7f - (sum(data) & 0x7f)) & 0x7f


def valid_checksum(data, expected):
    return checksum(data) == (expected & 0x7f)


def clean7(value):
    return value & 0x7f


def word7(low, high):
    return clean7(low) | (clean7(high) << 8)


def hex_word(value):
    return f"0x{value:04x}"


def diagnostic(now, event, **fields):
    record = {
        "ts": timestamp(now),
        "type": "diagnostic",
        "event": event,
    }
    record.update(fields)
    return record


def inject_septett(frame):
    data = bytearray(frame[:4])
    septett = frame[4]
    for index in range(4):
        if septett & (1 << index):
            data[index] |= 0x80
    return bytes(data)


def read_unsigned_le(data, offset, bit_pos, bit_size):
    if bit_size <= 0:
        return None
    byte_count = (bit_pos + bit_size + 7) // 8
    raw = data[offset:offset + byte_count]
    if len(raw) < byte_count:
        return None
    value = int.from_bytes(raw, "little")
    return (value >> bit_pos) & ((1 << bit_size) - 1)


def sign_extend(value, bit_size):
    if value is None or bit_size <= 0:
        return value
    sign_bit = 1 << (bit_size - 1)
    if value & sign_bit:
        value -= 1 << bit_size
    return value


def decode_time_minutes(value):
    if value is None:
        return None
    return f"{value // 60:02d}:{value % 60:02d}"


def decode_field(field, payload):
    if field["fields"]:
        total = 0
        any_value = False
        for subfield in field["fields"]:
            subvalue = decode_field(subfield, payload)
            if subvalue is not None:
                total += subvalue["value"]
                any_value = True
        if not any_value:
            return None
        return {
            "name": field["name"],
            "key": field["key"],
            "value": total,
            "unit": field["unit"],
            "common_usage": field["common_usage"],
        }

    raw = read_unsigned_le(payload, field["offset"], field["bit_pos"], field["bit_size"])
    if raw is None:
        return None

    if field["bit_size"] in (15, 31):
        raw_value = sign_extend(raw, field["bit_size"])
    else:
        raw_value = raw

    value = raw_value * field["factor"]
    if isinstance(value, float):
        value = round(value, 6)
    if field["format"] == "t":
        display_value = decode_time_minutes(int(value))
    elif field["bit_size"] == 1:
        display_value = bool(value)
    else:
        display_value = value

    return {
        "name": field["name"],
        "key": field["key"],
        "value": display_value,
        "raw_value": raw,
        "unit": field["unit"],
        "common_usage": field["common_usage"],
    }


def decode_packet(packet, specs, now):
    source_name = specs["device_names"].get(packet["source"], f"0x{packet['source']:04x}")
    destination_name = specs["device_names"].get(packet["destination"], f"0x{packet['destination']:04x}")
    matches = [
        spec for spec in specs["packets"]
        if packet_matches(spec, packet["destination"], packet["source"], packet["command"])
    ]

    record = {
        "ts": timestamp(now),
        "type": "packet",
        "channel": packet["channel"],
        "source": f"0x{packet['source']:04x}",
        "source_name": source_name,
        "destination": f"0x{packet['destination']:04x}",
        "destination_name": destination_name,
        "command": f"0x{packet['command']:04x}",
        "frame_count": packet["frame_count"],
        "values": [],
    }

    if not matches:
        record["decoded"] = False
        return record

    spec = matches[0]
    record["decoded"] = True
    record["spec_file"] = os.path.basename(spec["spec_file"])

    values_by_key = {}
    for field in spec["fields"]:
        decoded = decode_field(field, packet["payload"])
        if not decoded:
            continue
        key = decoded["key"]
        if key in values_by_key:
            suffix = 2
            while f"{key}_{suffix}" in values_by_key:
                suffix += 1
            key = f"{key}_{suffix}"
            decoded["key"] = key
        values_by_key[key] = decoded["value"]
        record["values"].append(decoded)

    record["metrics"] = values_by_key
    return record


class VBusParser:
    def __init__(self, specs):
        self.specs = specs
        self.buffer = bytearray()

    def feed(self, data, now):
        self.buffer.extend(data)
        records = []
        diagnostics = []

        if len(self.buffer) > MAX_BUFFER_SIZE:
            diagnostics.append(diagnostic(
                now,
                "buffer_truncated",
                buffer_len=len(self.buffer),
                kept_bytes=512,
                reason="Parser buffer exceeded limit before sync recovery",
            ))
            self.buffer = self.buffer[-512:]

        while True:
            try:
                sync_index = self.buffer.index(0xaa)
            except ValueError:
                if self.buffer:
                    diagnostics.append(diagnostic(
                        now,
                        "discard_without_sync",
                        discarded_len=len(self.buffer),
                        discarded_prefix=self.buffer[:32].hex(),
                    ))
                self.buffer.clear()
                break

            if sync_index:
                diagnostics.append(diagnostic(
                    now,
                    "resync",
                    discarded_len=sync_index,
                    discarded_prefix=self.buffer[:min(sync_index, 32)].hex(),
                ))
                del self.buffer[:sync_index]

            if len(self.buffer) < 10:
                break

            protocol = clean7(self.buffer[5])
            if protocol == 0x10:
                frame_count = clean7(self.buffer[8])
                if frame_count > MAX_FRAME_COUNT:
                    diagnostics.append(diagnostic(
                        now,
                        "frame_count_unreasonable",
                        frame_count=frame_count,
                        raw_header=self.buffer[1:10].hex(),
                    ))
                    del self.buffer[0]
                    continue
                packet_len = 10 + frame_count * 6
            elif protocol == 0x20:
                packet_len = 16
            else:
                diagnostics.append(diagnostic(
                    now,
                    "unknown_protocol",
                    protocol=f"0x{protocol:02x}",
                    raw_protocol=f"0x{self.buffer[5]:02x}",
                    raw_prefix=self.buffer[:16].hex(),
                ))
                del self.buffer[0]
                continue

            if len(self.buffer) < packet_len:
                break

            raw_packet = bytes(self.buffer[:packet_len])
            del self.buffer[:packet_len]

            if protocol != 0x10:
                continue

            raw_header = raw_packet[1:9]
            clean_header = bytes(clean7(byte) for byte in raw_header)
            header_has_msb = any(byte & 0x80 for byte in raw_header)
            if header_has_msb:
                diagnostics.append(diagnostic(
                    now,
                    "header_msb",
                    raw_header=raw_header.hex(),
                    clean_header=clean_header.hex(),
                    raw_destination=hex_word(raw_packet[1] | (raw_packet[2] << 8)),
                    destination=hex_word(word7(raw_packet[1], raw_packet[2])),
                    raw_source=hex_word(raw_packet[3] | (raw_packet[4] << 8)),
                    source=hex_word(word7(raw_packet[3], raw_packet[4])),
                    raw_command=hex_word(raw_packet[6] | (raw_packet[7] << 8)),
                    command=hex_word(word7(raw_packet[6], raw_packet[7])),
                    frame_count=clean7(raw_packet[8]),
                ))

            if not valid_checksum(raw_packet[1:9], raw_packet[9]):
                diagnostics.append(diagnostic(
                    now,
                    "header_checksum_error",
                    expected=f"0x{checksum(raw_packet[1:9]):02x}",
                    actual=f"0x{raw_packet[9]:02x}",
                    actual_clean=f"0x{clean7(raw_packet[9]):02x}",
                    raw_header=raw_header.hex(),
                    raw_packet_prefix=raw_packet[:min(len(raw_packet), 64)].hex(),
                ))
                continue

            frame_count = clean7(raw_packet[8])
            frames = raw_packet[10:]
            payload = bytearray()
            valid = True
            frame_msb = []
            for index in range(frame_count):
                frame = frames[index * 6:index * 6 + 6]
                if len(frame) == 6 and any(byte & 0x80 for byte in frame):
                    frame_msb.append({
                        "frame_index": index,
                        "raw_frame": frame.hex(),
                        "clean_frame": bytes(clean7(byte) for byte in frame).hex(),
                    })
                if len(frame) != 6 or not valid_checksum(frame[:5], frame[5]):
                    diagnostics.append(diagnostic(
                        now,
                        "frame_checksum_error",
                        frame_index=index,
                        frame_len=len(frame),
                        expected=f"0x{checksum(frame[:5]):02x}" if len(frame) >= 5 else None,
                        actual=f"0x{frame[5]:02x}" if len(frame) == 6 else None,
                        actual_clean=f"0x{clean7(frame[5]):02x}" if len(frame) == 6 else None,
                        raw_frame=frame.hex(),
                    ))
                    valid = False
                    break
                payload.extend(inject_septett(bytes(clean7(byte) for byte in frame)))
            if not valid:
                continue
            if frame_msb:
                diagnostics.append(diagnostic(
                    now,
                    "frame_msb_cleaned",
                    count=len(frame_msb),
                    frames=frame_msb,
                ))

            packet = {
                "destination": word7(raw_packet[1], raw_packet[2]),
                "source": word7(raw_packet[3], raw_packet[4]),
                "protocol": protocol,
                "command": word7(raw_packet[6], raw_packet[7]),
                "frame_count": frame_count,
                "channel": 0,
                "payload": bytes(payload),
            }
            record = decode_packet(packet, self.specs, now)
            if header_has_msb:
                record["header_msb"] = True
                record["raw_source"] = hex_word(raw_packet[3] | (raw_packet[4] << 8))
                record["raw_destination"] = hex_word(raw_packet[1] | (raw_packet[2] << 8))
                record["raw_command"] = hex_word(raw_packet[6] | (raw_packet[7] << 8))
            records.append(record)

        return records, diagnostics


def open_serial(path, baud):
    fd = os.open(path, os.O_RDONLY | os.O_NOCTTY | os.O_NONBLOCK)
    try:
        configure_serial(fd, baud)
    except Exception:
        os.close(fd)
        raise
    return fd


def ensure_log_dir(path):
    os.makedirs(path, exist_ok=True)


def open_logs(log_dir, now):
    slug = date_slug(now)
    raw_path = os.path.join(log_dir, f"vbus-{slug}.raw")
    jsonl_path = os.path.join(log_dir, f"vbus-{slug}.jsonl")
    values_path = os.path.join(log_dir, f"vbus-values-{slug}.jsonl")
    diagnostics_path = os.path.join(log_dir, f"vbus-diagnostics-{slug}.jsonl")
    return (
        raw_path,
        jsonl_path,
        values_path,
        diagnostics_path,
        open(raw_path, "ab", buffering=0),
        None,
        open(values_path, "a", buffering=1),
        open(diagnostics_path, "a", buffering=1),
    )


def log_record(jsonl_file, port, baud, data, now):
    jsonl_file.write(json.dumps({
        "ts": timestamp(now),
        "port": port,
        "baud": baud,
        "length": len(data),
        "hex": data.hex(),
    }, separators=(",", ":")) + "\n")


def run(args):
    ensure_log_dir(args.log_dir)
    specs = load_specs(args.spec_glob)
    parser = VBusParser(specs)
    fd = open_serial(args.port, args.baud)
    started = time.monotonic()
    current_day = None
    raw_file = None
    jsonl_file = None
    values_file = None
    diagnostics_file = None
    last_decoded_ts = None

    try:
        print(f"listening port={args.port} baud={args.baud} log_dir={args.log_dir}", flush=True)
        print(f"loaded {len(specs['packets'])} packet specs from {len(specs['paths'])} files", flush=True)

        while running:
            if args.duration and time.monotonic() - started >= args.duration:
                break

            readable, _, _ = select.select([fd], [], [], args.poll_interval)
            if not readable:
                continue

            try:
                data = os.read(fd, args.read_size)
            except OSError as exc:
                if exc.errno in (errno.EAGAIN, errno.EWOULDBLOCK):
                    continue
                raise

            if not data:
                continue

            now = utc_now()
            day = date_slug(now)
            if day != current_day:
                if raw_file:
                    raw_file.close()
                if jsonl_file:
                    jsonl_file.close()
                if values_file:
                    values_file.close()
                if diagnostics_file:
                    diagnostics_file.close()
                raw_path, jsonl_path, values_path, diagnostics_path, raw_file, jsonl_file, values_file, diagnostics_file = open_logs(args.log_dir, now)
                if args.raw_jsonl:
                    jsonl_file = open(jsonl_path, "a", buffering=1)
                current_day = day
                raw_json_status = jsonl_path if args.raw_jsonl else "disabled"
                print(f"logging raw={raw_path} jsonl={raw_json_status} values={values_path} diagnostics={diagnostics_path}", flush=True)

            raw_file.write(data)
            if jsonl_file:
                log_record(jsonl_file, args.port, args.baud, data, now)
            records, diagnostics = parser.feed(data, now)
            for item in diagnostics:
                diagnostics_file.write(json.dumps(item, ensure_ascii=False, separators=(",", ":")) + "\n")
            for record in records:
                values_file.write(json.dumps(record, ensure_ascii=False, separators=(",", ":")) + "\n")
                if record.get("decoded"):
                    if last_decoded_ts is not None:
                        gap = (now - last_decoded_ts).total_seconds()
                        if gap >= args.gap_warn_seconds:
                            diagnostics_file.write(json.dumps(diagnostic(
                                now,
                                "decoded_gap",
                                seconds=round(gap, 3),
                                previous_ts=timestamp(last_decoded_ts),
                                current_source=record.get("source"),
                                current_command=record.get("command"),
                            ), ensure_ascii=False, separators=(",", ":")) + "\n")
                    last_decoded_ts = now
                if args.verbose and record.get("decoded"):
                    print(f"{record['ts']} {record['source_name']} {record['metrics']}", flush=True)
            if args.verbose:
                print(f"{timestamp(now)} len={len(data)} hex={data.hex()}", flush=True)
    finally:
        os.close(fd)
        if raw_file:
            raw_file.close()
        if jsonl_file:
            jsonl_file.close()
        if values_file:
            values_file.close()
        if diagnostics_file:
            diagnostics_file.close()


def parse_args(argv):
    parser = argparse.ArgumentParser(description="Raw RESOL VBus serial logger")
    parser.add_argument("--port", default=DEFAULT_PORT)
    parser.add_argument("--baud", type=int, default=9600)
    parser.add_argument("--log-dir", default=os.path.expanduser("~/DeltaSOL/logs"))
    parser.add_argument("--spec-glob", default=DEFAULT_SPEC_GLOB)
    parser.add_argument("--duration", type=float, default=0, help="Stop after N seconds; 0 means run until signal")
    parser.add_argument("--poll-interval", type=float, default=1.0)
    parser.add_argument("--read-size", type=int, default=4096)
    parser.add_argument("--gap-warn-seconds", type=float, default=3.0)
    parser.add_argument("--raw-jsonl", action="store_true", help="Also log every raw serial read as JSONL; disabled by default to avoid huge logs")
    parser.add_argument("--verbose", action="store_true")
    return parser.parse_args(argv)


def main(argv):
    signal.signal(signal.SIGTERM, stop)
    signal.signal(signal.SIGINT, stop)
    args = parse_args(argv)
    run(args)
    return 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv[1:]))
