"""
eSmartLib scan bridge (USB version).

GM65 -> ESP32 -> USB serial -> this script -> api/scan.php (Apache/XAMPP)

The website pages (attendance / borrow / return) show the popup, sound and
table update by themselves: scan.php logs every result to the scan_events
table and the page scripts poll it. This script forwards scans, tells the ESP32
whether they worked (LED feedback), and switches the ESP32 mode to match the
page the librarian opens (api/scan_mode.php), so the BOOT button is optional.

Setup:   pip install pyserial
Run:     py scan-bridge.py
Close the Arduino Serial Monitor first (one program per COM port).
"""
import json
import os
import re
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

import serial
import serial.tools.list_ports

# ---- CONFIG ---------------------------------------------------------------
PORT = os.environ.get("ESMARTLIB_PORT") or None   # e.g. "COM5"; None = auto-detect / ask
BAUD = 115200
# If Apache uses another port (e.g. 8080) change it here or set ESMARTLIB_URL.
SERVER_URL = os.environ.get(
    "ESMARTLIB_URL", "http://127.0.0.1/esmartlib_rhsti/api/scan.php"
)
DEVICE_ID = "ESP32-01"
# Where the pages store the wanted mode. Default: api/scan_mode.php next to scan.php.
MODE_URL = os.environ.get("ESMARTLIB_MODE_URL") or SERVER_URL.rsplit("/", 1)[0] + "/scan_mode.php"
VALID_MODES = ("attendance", "borrow", "return")
MODE_POLL_SECONDS = 1.0
# Set ESMARTLIB_AUTOMODE=0 to turn off page-driven mode switching (BOOT button / console only).
AUTO_MODE = os.environ.get("ESMARTLIB_AUTOMODE", "1").strip().lower() not in ("0", "false", "no", "off")
# ---------------------------------------------------------------------------

HERE = os.path.dirname(os.path.abspath(__file__))
write_lock = threading.Lock()
current_ser = None


def load_device_key():
    """Same key api/scan.php uses: env var first, else scan-device-key.php."""
    key = os.environ.get("ESMARTLIB_SCAN_DEVICE_KEY", "").strip()
    if len(key) >= 32:
        return key
    path = os.path.join(HERE, "scan-device-key.php")
    try:
        with open(path, encoding="utf-8") as f:
            m = re.search(r"return\s+['\"]([^'\"]{32,})['\"]\s*;", f.read())
        if m:
            return m.group(1)
    except OSError:
        pass
    sys.exit(
        "No device key found. Keep scan-device-key.php next to scan-bridge.py "
        "(it must contain a key of at least 32 characters)."
    )


DEVICE_KEY = load_device_key()


def pick_port():
    if PORT:
        return PORT
    ports = list(serial.tools.list_ports.comports())
    if not ports:
        sys.exit("No serial ports found. Check the USB DATA cable (not charge-only).")
    for p in ports:
        desc = (p.description or "").lower()
        if any(k in desc for k in ("cp210", "ch340", "ch910", "usb serial", "uart")):
            return p.device
    print("Available ports:")
    for i, p in enumerate(ports):
        print(f"  [{i}] {p.device} - {p.description}")
    return ports[int(input("Select port number: "))].device


def open_serial(port):
    """Open without toggling DTR/RTS so the ESP32 does not reset (and lose its mode)."""
    ser = serial.Serial()
    ser.port = port
    ser.baudrate = BAUD
    ser.timeout = 1
    ser.dtr = False
    ser.rts = False
    ser.open()
    return ser


def send(ser, text):
    with write_lock:
        ser.write((text + "\n").encode("utf-8"))


def normalize_code(code):
    """STU:230631|NAME:Juan -> STU:230631 (person QR may carry extra fields)."""
    code = code.strip()
    if code.startswith(("STU:", "TCH:")) and "|" in code:
        code = code.split("|", 1)[0].strip()
    return code


def parse_scan(payload):
    """payload = '<mode>|<borrower>|<code>'. The code itself may contain '|'."""
    parts = payload.split("|", 2)
    if len(parts) != 3:
        return None
    mode, borrower, code = parts
    return mode.strip(), normalize_code(borrower), normalize_code(code)


def post_scan(mode, borrower, code):
    data = {
        "device_key": DEVICE_KEY,
        "device": DEVICE_ID,
        "mode": mode,
        "code": code,
    }
    if borrower:
        data["borrower"] = borrower
    body = urllib.parse.urlencode(data).encode("utf-8")
    req = urllib.request.Request(
        SERVER_URL, data=body,
        headers={"Content-Type": "application/x-www-form-urlencoded"},
    )
    try:
        with urllib.request.urlopen(req, timeout=5) as r:
            http_code, text = r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        http_code, text = e.code, e.read().decode("utf-8", "replace")
    except Exception as e:
        return "error", "", f"Server unreachable: {e}"

    print(f"[HTTP {http_code}] {text[:300]}")

    try:
        j = json.loads(text)
    except ValueError:
        return "error", "", f"HTTP {http_code}: invalid response"

    status = j.get("status", "error")
    if not (200 <= http_code < 300):
        status = "error"
    return status, j.get("action", ""), j.get("message", "")


def check_server():
    """One harmless request at startup so key/URL problems show up immediately."""
    status, action, message = post_scan("attendance", "", "PING")
    if action in ("auth", "config"):
        print(f"[!] Server rejected the device key ({action}): {message}")
        print("    Check scan-device-key.php (32+ characters) and restart Apache if you use SetEnv.")
    elif action in ("", "server") and status == "error":
        print(f"[!] Server problem: {message}")
        print(f"    Is Apache/MySQL running in XAMPP? URL: {SERVER_URL}")
    else:
        print("[OK] Server reachable and device key accepted.")


_last_mode_problem = [""]


def mode_problem(text):
    """Print each different auto-mode problem once, so the console is not flooded."""
    if text != _last_mode_problem[0]:
        _last_mode_problem[0] = text
        print(f"[MODE] {text}")


def fetch_requested_mode():
    """Ask the server which mode the open page wants. Returns (mode, version) or None."""
    body = urllib.parse.urlencode({"device_key": DEVICE_KEY, "device": DEVICE_ID}).encode("utf-8")
    req = urllib.request.Request(
        MODE_URL, data=body,
        headers={"Content-Type": "application/x-www-form-urlencoded"},
    )
    try:
        with urllib.request.urlopen(req, timeout=3) as r:
            text = r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        snippet = e.read().decode("utf-8", "replace").strip().replace("\n", " ")[:160]
        mode_problem(f"auto-mode: HTTP {e.code} from {MODE_URL} {snippet}")
        return None
    except Exception as e:
        mode_problem(f"auto-mode: cannot reach {MODE_URL}: {e}")
        return None
    try:
        j = json.loads(text)
    except ValueError:
        mode_problem("auto-mode: reply is not JSON (is api/scan_mode.php uploaded?): "
                     + text.strip().replace("\n", " ")[:120])
        return None
    if not j.get("ok"):
        mode_problem("auto-mode: server said: " + str(j.get("message", "not ok")))
        return None
    if _last_mode_problem[0]:
        print("[MODE] auto-mode connection restored.")
        _last_mode_problem[0] = ""
    return str(j.get("mode", "")), int(j.get("version", 0))


class ModeSync:
    """Sends MODE:<x> to the ESP32 whenever a page asks for it (version changes)."""

    def __init__(self, fetch=fetch_requested_mode):
        self.fetch = fetch
        self.last_version = None

    def reset(self):
        self.last_version = None

    def step(self, ser):
        got = self.fetch()
        if got is None:
            return None
        mode, version = got
        if self.last_version is not None and version == self.last_version:
            return None
        self.last_version = version
        if mode not in VALID_MODES:
            return None
        send(ser, "MODE:" + mode)
        print(f"[MODE] page requested {mode}")
        return mode


mode_sync = ModeSync()


def mode_sync_loop():
    while True:
        ser = current_ser
        if ser is None:
            mode_sync.reset()          # re-apply the page's mode after a reconnect
        else:
            try:
                mode_sync.step(ser)
            except Exception as e:
                print("[MODE] sync failed:", e)
        time.sleep(MODE_POLL_SECONDS)


def check_mode_endpoint():
    """Startup check for auto-mode, same idea as check_server()."""
    if not AUTO_MODE:
        print("[MODE] auto-mode is OFF (ESMARTLIB_AUTOMODE=0). Use the BOOT button or the console.")
        return
    got = fetch_requested_mode()
    if got is None:
        print("[!] Auto-mode is not working (reason above). Scanning still works; "
              "use the ESP32 BOOT button or type 'mode return' here.")
    else:
        print(f"[OK] Auto-mode ready (page mode: {got[0] or 'none opened yet'}).")


def clean(s):
    return str(s).replace("\r", " ").replace("\n", " ").replace("|", "/")


def console_input():
    print("The mode follows the page you open (attendance / borrow / return).")
    print("Manual override: mode attendance | mode borrow | mode return")
    while True:
        try:
            line = input().strip().lower()
        except EOFError:
            return
        if line.startswith("mode "):
            if current_ser is not None:
                try:
                    send(current_ser, "MODE:" + line[5:].strip())
                except Exception as e:
                    print("Send failed:", e)
            else:
                print("Not connected.")
        elif line:
            print("Unknown command.")


def handle_line(ser, line):
    if line == "READY":
        print("[ESP32] READY")
    elif line.startswith("LOG:"):
        print("[ESP32]", line[4:])
    elif line.startswith("SCAN:"):
        parsed = parse_scan(line[5:])
        if parsed is None:
            print("[BAD SCAN LINE]", line)
            send(ser, "RES:error||Bad scan line")
            return
        mode, borrower, code = parsed
        print(f"[SCAN] mode={mode} borrower={borrower or '-'} code={code}")
        status, action, message = post_scan(mode, borrower, code)
        print(f"[RESULT] {status} / {action} / {message}")
        send(ser, f"RES:{clean(status)}|{clean(action)}|{clean(message)}")
    else:
        print("[?]", line)


def main():
    global current_ser
    port = pick_port()
    check_server()
    check_mode_endpoint()
    threading.Thread(target=console_input, daemon=True).start()
    if AUTO_MODE:
        threading.Thread(target=mode_sync_loop, daemon=True).start()

    while True:
        try:
            print(f"Opening {port} @ {BAUD}...")
            ser = open_serial(port)
            current_ser = ser
            print("Connected. Waiting for scans...")
            while True:
                raw = ser.readline()
                if not raw:
                    continue
                line = raw.decode("utf-8", "replace").strip()
                if line:
                    try:
                        handle_line(ser, line)
                    except serial.SerialException:
                        raise
                    except Exception as e:      # a bad line must not stop the bridge
                        print(f"[ERROR] could not handle line {line!r}: {e!r}")
        except serial.SerialException as e:
            current_ser = None
            print(f"Serial error: {e}. Retrying in 3s (is Arduino Serial Monitor closed?)")
            time.sleep(3)


if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        pass
