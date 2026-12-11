// eSmartLib scanner - USB version (no WiFi, no router, no internet).
// ESP32 reads the GM65 and talks to the PC over USB serial.
// scan_bridge.py on the PC forwards each scan to Apache/PHP at 127.0.0.1.
//
// Do NOT print anything else on Serial except the protocol lines.
// Close Arduino Serial Monitor while scan_bridge.py is running.
//
// Mode can be changed by: (a) BOOT button on the ESP32 (GPIO0),
//                         (b) typing "mode borrow" in the scan_bridge.py console.

#define GM65_RX    16
#define GM65_TX    17
#define STATUS_LED 2
#define MODE_BTN   0     // BOOT button on most DevKit boards

const unsigned long LINE_IDLE_MS        = 80;
const unsigned long BORROWER_TIMEOUT_MS = 30000;
const unsigned long DUPLICATE_WINDOW_MS = 1500;
const unsigned long RESPONSE_TIMEOUT_MS = 8000;
const size_t        MAX_CODE_LEN        = 2048;

String currentMode = "attendance";
String borrowerCode = "";
unsigned long borrowerSetAt = 0;

String lineBuf = "";
unsigned long lastByteAt = 0;
String pcBuf = "";

String lastCode = "";
unsigned long lastCodeAt = 0;

// waiting for PC response
bool waiting = false;
bool pendingIdentify = false;
String pendingCode = "";
unsigned long pendingAt = 0;

// button
bool btnLast = HIGH;
unsigned long btnChangedAt = 0;

// ---------- LED ----------
void blinkLed(int times, int ms) {
  for (int i = 0; i < times; i++) {
    digitalWrite(STATUS_LED, HIGH); delay(ms);
    digitalWrite(STATUS_LED, LOW);  delay(ms);
  }
}

void feedbackOk()         { blinkLed(1, 150); }
void feedbackIdentified() { blinkLed(2, 100); }
void feedbackFail()       { blinkLed(3, 80);  }

void feedbackMode() {      // attendance=1, borrow=2, return=3 long blinks
  int n = currentMode == "attendance" ? 1 : (currentMode == "borrow" ? 2 : 3);
  blinkLed(n, 250);
}

void logToPc(const String& text) {
  Serial.print("LOG:");
  Serial.println(text);
}

// ---------- Mode ----------
void setMode(String mode) {
  mode.trim();
  mode.toLowerCase();
  if (mode != "attendance" && mode != "borrow" && mode != "return") {
    logToPc("Invalid mode. Use attendance, borrow, or return.");
    return;
  }
  currentMode = mode;
  borrowerCode = "";
  borrowerSetAt = 0;
  waiting = false;
  logToPc("Mode set to: " + currentMode);
  feedbackMode();
}

void cycleMode() {
  if (currentMode == "attendance") setMode("borrow");
  else if (currentMode == "borrow") setMode("return");
  else setMode("attendance");
}

void handleButton() {
  bool state = digitalRead(MODE_BTN);
  if (state != btnLast && millis() - btnChangedAt > 50) {
    btnChangedAt = millis();
    btnLast = state;
    if (state == LOW) cycleMode();
  }
}

// ---------- GM65 ----------
bool readScannerLine(String& out) {
  while (Serial2.available()) {
    char c = (char)Serial2.read();
    lastByteAt = millis();
    if (c == '\r' || c == '\n') {
      if (lineBuf.length() > 0) {
        out = lineBuf;
        lineBuf = "";
        return true;
      }
      continue;
    }
    if (lineBuf.length() < MAX_CODE_LEN) lineBuf += c;
  }
  if (lineBuf.length() > 0 && millis() - lastByteAt > LINE_IDLE_MS) {
    out = lineBuf;
    lineBuf = "";
    return true;
  }
  return false;
}

// ---------- Scan handling ----------
void handleScan(String code) {
  unsigned long now = millis();

  // Person QR may look like "STU:230631|NAME:Juan". Keep only "STU:230631"
  // so '|' never breaks the SCAN:<mode>|<borrower>|<code> protocol.
  if (code.startsWith("STU:") || code.startsWith("TCH:")) {
    int bar = code.indexOf('|');
    if (bar > 0) code = code.substring(0, bar);
    code.trim();
  }

  if (waiting) {
    logToPc("Still waiting for previous scan result.");
    return;
  }
  if (code == lastCode && now - lastCodeAt < DUPLICATE_WINDOW_MS) return;
  lastCode = code;
  lastCodeAt = now;

  bool transactionMode = currentMode == "borrow" || currentMode == "return";
  bool personCode = code.startsWith("STU:") || code.startsWith("TCH:");
  bool identifyingBorrower = transactionMode && personCode;

  if (borrowerCode.length() > 0 && now - borrowerSetAt > BORROWER_TIMEOUT_MS) {
    borrowerCode = "";
    logToPc("Borrower QR expired. Scan the person QR again.");
  }
  // A book scanned without an ID is still sent: api/scan.php answers "scan the ID first",
  // and the borrow/return page shows that message with the error sound.

  String requestBorrower = (transactionMode && !identifyingBorrower) ? borrowerCode : "";

  pendingIdentify = identifyingBorrower;
  pendingCode = code;
  pendingAt = now;
  waiting = true;

  Serial.print("SCAN:");
  Serial.print(currentMode);
  Serial.print("|");
  Serial.print(requestBorrower);
  Serial.print("|");
  Serial.println(code);
}

// RES:<status>|<action>|<message>
void handleResult(const String& data) {
  if (!waiting) return;
  waiting = false;

  int p1 = data.indexOf('|');
  int p2 = (p1 >= 0) ? data.indexOf('|', p1 + 1) : -1;
  String status = p1 >= 0 ? data.substring(0, p1) : data;
  String action = (p1 >= 0 && p2 >= 0) ? data.substring(p1 + 1, p2) : "";

  bool success = (status == "ok");

  if (pendingIdentify) {
    if (success && action == "identified") {
      borrowerCode = pendingCode;
      borrowerSetAt = millis();
    } else {
      borrowerCode = "";
    }
  } else if (success && (action == "borrow" || action == "return")) {
    // Keep the same person for more books; the 30 s window restarts after each book.
    borrowerSetAt = millis();
  }

  if (!success) feedbackFail();
  else if (action == "identified") feedbackIdentified();
  else feedbackOk();
}

// ---------- PC messages ----------
void handlePcMessages() {
  while (Serial.available()) {
    char c = (char)Serial.read();
    if (c == '\n') {
      pcBuf.trim();
      if (pcBuf.startsWith("RES:")) handleResult(pcBuf.substring(4));
      else if (pcBuf.startsWith("MODE:")) setMode(pcBuf.substring(5));
      pcBuf = "";
    } else if (c != '\r' && pcBuf.length() < 256) {
      pcBuf += c;
    }
  }
}

void checkResponseTimeout() {
  if (waiting && millis() - pendingAt > RESPONSE_TIMEOUT_MS) {
    waiting = false;
    logToPc("No response from PC bridge/server.");
    feedbackFail();
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(STATUS_LED, OUTPUT);
  pinMode(MODE_BTN, INPUT_PULLUP);

  Serial2.setRxBufferSize(2048);   // before begin()
  Serial2.begin(9600, SERIAL_8N1, GM65_RX, GM65_TX);

  delay(200);
  Serial.println("READY");
  logToPc("Mode: attendance");
}

void loop() {
  handlePcMessages();
  handleButton();
  checkResponseTimeout();

  String code;
  if (!readScannerLine(code)) return;
  code.trim();
  if (code.length() == 0) return;

  handleScan(code);
}