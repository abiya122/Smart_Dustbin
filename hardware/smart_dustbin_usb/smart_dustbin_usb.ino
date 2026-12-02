/*
 * ===========================================================================
 *  SMART DUSTBIN — Arduino Uno (USB version)
 * ===========================================================================
 *  FLOW
 *    STEP 1  Waste is placed on the water sensor.
 *    STEP 2  The ULTRASONIC sensor (U1) confirms that waste is really there.
 *    STEP 3  The WATER sensor (W1) checks the waste:
 *              liquid present  -> WET
 *              no liquid       -> DRY
 *            "Liquid present" = the reading CHANGES a lot from the dry reading.
 *            Some water sensors read HIGHER when wet, others (boards with a
 *            small blue module / LM393) read LOWER — both work.
 *    STEP 4  The SERVO (S1) tilts the tray:
 *              LEFT  -> wet bin  (yellow LED)
 *              RIGHT -> dry bin  (green LED)
 *            then goes back to the middle and waits for the waste to leave.
 *
 *  Every step is printed in the Serial Monitor (9600) and the result is sent
 *  to the website over the USB cable (one JSON line).
 *
 *  Upload: Arduino IDE -> Board "Arduino Uno" -> port -> Upload.
 *  Then close the Serial Monitor, open the dashboard in Chrome/Edge and click
 *  "Connect Arduino" once. Keep the water sensor EMPTY while the Arduino
 *  starts — it learns the empty / dry readings then.
 *
 * ---------------------------------------------------------------------------
 *  WIRING
 * ---------------------------------------------------------------------------
 *   ID  Part                    Where                          Pins
 *   U1  HC-SR04 ultrasonic      Low beside the water sensor,   TRIG D2  ECHO D3
 *                               angled DOWN at it (2-9 cm away)
 *   W1  Water sensor            Where the waste is placed      S -> A0
 *   S1  Servo (MG996R)          Under the tray                 signal -> D9
 *       Green LED  (DRY)        + 220 ohm resistor             D7
 *       Yellow LED (WET)        + 220 ohm resistor             D8
 *   L1  LCD 16x2 with I2C board (4 pins)                       SDA -> A4  SCL -> A5
 *                                                              VCC -> 5V  GND -> GND
 *       The LCD address (0x27 or 0x3F) is found automatically. If the
 *       screen is lit but blank, turn the small blue knob on the back.
 *       The LCD shows whether the waste is WET or DRY and which bin it goes to.
 *
 *   Bins:  WET bin on the LEFT,  DRY bin on the RIGHT.
 *   U1 and W1: VCC -> 5V, GND -> GND.
 *   MG996R needs its OWN 5-6 V / 2 A supply (4x AA or adapter):
 *     supply (+) -> red, supply (-) -> brown AND an Arduino GND pin.
 * ===========================================================================
 */

#include <Servo.h>
#include <Wire.h>

/* ---------- Pins ---------- */
const int U1_TRIG    = 2;    // ultrasonic
const int U1_ECHO    = 3;
const int WATER_PIN  = A0;   // water sensor S
const int SERVO_PIN  = 9;    // tilting tray
const int LED_GREEN  = 7;    // DRY
const int LED_YELLOW = 8;    // WET
const int LCD_SDA    = A4;   // LCD 16x2 I2C (L1) data  - fixed I2C pin on the Uno, used by Wire
const int LCD_SCL    = A5;   // LCD 16x2 I2C (L1) clock - fixed I2C pin on the Uno, used by Wire
                             // LCD VCC -> 5V, LCD GND -> GND

/* ---------- Settings (adjust to your build) ---------- */
// STEP 2 — ultrasonic
// No distance limit: waste = U1's reading CHANGES from the empty reading it
// learned at start-up (any distance, closer or farther).
const int  WASTE_CHANGE_CM = 1;     // change needed. Triggers with nothing there? use 2.
const int  CONFIRM_TIMES   = 5;     // U1 must see the waste this many times in a row
// STEP 3 — water sensor
const int  LIQUID_CHANGE   = 80;    // LIQUID = reading moves this much away from the dry reading
                                    // (up OR down). Wet waste still shows as DRY? use 40.
                                    // Dry waste shows as WET? use 150.
const int  WATER_UNSTABLE  = 150;   // readings jumping more than this = loose wire
// STEP 4 — servo
const int  SERVO_CENTER    = 90;    // tray level
const int  SERVO_LEFT      = 150;   // tilt LEFT  -> wet bin   (swapped to match how the servo is mounted)
const int  SERVO_RIGHT     = 30;    // tilt RIGHT -> dry bin   (wrong way? swap 30 and 150)
const unsigned long TILT_MS = 1500; // how long the tray stays tilted
const int  SERVO_STEP_MS   = 8;     // smaller = faster tilt; slower tilt draws less current
const int  SERVO_MIN_US    = 500;   // MG996R pulse width at 0 degrees   (TowerPro spec 500-2500 us)
const int  SERVO_MAX_US    = 2500;  // MG996R pulse width at 180 degrees

// LCD
const unsigned long RESULT_MS = 3000;     // how long the LCD shows the WET/DRY result

const unsigned long STATUS_EVERY = 3000;   // status line to the website

/* ---------- State ---------- */
Servo tray;
long emptyCm  = 0;          // U1 distance when nothing is on the water sensor (learned)
int  dryWater = 0;          // W1 reading when dry (learned, kept up to date)
bool waitingForRemoval = false;
bool greenOn = false, yellowOn = false;
byte lcdAddr = 0;            // I2C address of the LCD, 0 = not found (yet)

/* ======================================================================= */

void setup() {
  Serial.begin(9600);
  Wire.begin();
  lcdBegin(true);
  lcdShow("Smart Dustbin", "Starting...");
  pinMode(U1_TRIG, OUTPUT);
  pinMode(U1_ECHO, INPUT);
  pinMode(LED_GREEN, OUTPUT);
  pinMode(LED_YELLOW, OUTPUT);

  delay(500);                // let the servo's power supply settle first
  servoTo(SERVO_CENTER);     // level the tray
  servoRelease();            // no signal while idle = less current

  Serial.println(F("# Smart Dustbin ready (firmware 3.4)"));
  Serial.print(F("# Servo signal on pin D"));
  Serial.print(SERVO_PIN);
  Serial.println(F(" (MG996R, 500-2500 us)"));
  calibrate();
  Serial.println(F("{\"t\":\"hello\",\"fw\":\"3.4\"}"));
  sendLine("status", "");
  lcdIdle();
}

void loop() {
  static unsigned long lastStatus = 0;
  static unsigned long lastSort = 0;
  static int emptyCount = 0;

  handleCommands();
  long cm = readUltrasonic();

  if (waitingForRemoval) {
    // After sorting: wait until the water sensor is empty again
    if (wastePresent(cm)) emptyCount = 0;
    else if (++emptyCount >= 5) {
      waitingForRemoval = false;
      emptyCount = 0;
      setLeds(false, false);
      Serial.println(F("# Ready for the next waste"));
      lcdIdle();
    }
  } else if (wastePresent(cm) && millis() - lastSort > 2000) {
    // STEP 1 + 2: waste placed -> confirm it with the ultrasonic
    if (confirmWaste()) {
      sortWaste();
      lastSort = millis();
      waitingForRemoval = true;
    }
  }

  static unsigned long lastLcdTry = 0;
  if (!lcdAddr && millis() - lastLcdTry > 3000) {
    lastLcdTry = millis();
    lcdBegin(false);
    if (lcdAddr) lcdIdle();
  }

  if (millis() - lastStatus > STATUS_EVERY) {
    lastStatus = millis();
    if (!waitingForRemoval && !wastePresent(readUltrasonic())) trackDryWater();
    sendLine("status", "");
  }
  delay(40);
}

/* ======================================================================= */
/*  STEP 2 — ULTRASONIC: is there waste on the water sensor?               */
/* ======================================================================= */

// One ping: distance in cm, 0 = no echo
long pingOnce() {
  digitalWrite(U1_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(U1_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(U1_TRIG, LOW);
  long us = pulseIn(U1_ECHO, HIGH, 30000);
  return us / 58;
}

// Middle of 3 pings: at 2-9 cm a single echo jumps around, the middle one doesn't
long readUltrasonic() {
  long a = pingOnce(); delay(15);
  long b = pingOnce(); delay(15);
  long c = pingOnce();
  if (a > b) { long t = a; a = b; b = t; }
  if (b > c) { long t = b; b = c; c = t; }
  if (a > b) { long t = a; a = b; b = t; }
  return b;
}

bool wastePresent(long cm) {
  if (cm < 2) return false;                                 // no echo / too close to measure
  if (emptyCm == 0) return true;                            // nothing echoed when empty: any echo = waste
  return abs(cm - emptyCm) >= WASTE_CHANGE_CM;              // reading changed from empty = waste
}

// U1 must see the waste several times in a row, at about the same distance
bool confirmWaste() {
  long first = -1;
  for (int i = 0; i < CONFIRM_TIMES; i++) {
    long cm = readUltrasonic();
    if (!wastePresent(cm)) return false;
    if (first < 0) first = cm;
    else if (abs(cm - first) > 4) return false;
    delay(60);
  }
  Serial.print(F("# STEP 2  Ultrasonic: waste confirmed at "));
  Serial.print(first);
  Serial.println(F(" cm"));
  lcdShow("Checking...", "Water sensor");
  return true;
}

/* ======================================================================= */
/*  STEP 3 — WATER SENSOR: liquid (WET) or no liquid (DRY)?                */
/*  STEP 4 — SERVO: tilt LEFT (wet) or RIGHT (dry)                         */
/* ======================================================================= */

void sortWaste() {
  delay(300);                               // let the waste settle on the sensor
  int spread = 0;
  int water = readWater(&spread);

  if (spread > WATER_UNSTABLE) {
    Serial.print(F("# STEP 3  Water sensor unstable (spread "));
    Serial.print(spread);
    Serial.println(F(") - check the S wire on A0. Not sorting."));
    lcdShow("Sensor error", "Check water wire");
    return;
  }

  int change = water - dryWater;            // + or - depending on the sensor type
  bool liquid = abs(change) >= LIQUID_CHANGE;

  Serial.print(F("# STEP 3  Water sensor: "));
  Serial.print(water);
  Serial.print(F(" (dry "));
  Serial.print(dryWater);
  Serial.print(F(", change "));
  if (change > 0) Serial.print('+');
  Serial.print(change);
  Serial.println(liquid ? F(") -> liquid present -> WET") : F(") -> no liquid -> DRY"));

  // The website watches for this line to move the flap at the same moment
  Serial.print(F("# Item detected by U1, water="));
  Serial.print(water);
  Serial.println(liquid ? F(" -> WET") : F(" -> DRY"));

  Serial.println(liquid ? F("# STEP 4  Servo -> LEFT (wet bin)") : F("# STEP 4  Servo -> RIGHT (dry bin)"));
  setLeds(!liquid, liquid);

  // Show the result on the LCD while the tray tilts
  lcdShow(liquid ? "WET waste" : "DRY waste", liquid ? "-> LEFT bin" : "-> RIGHT bin");

  tilt(liquid);
  sendLine("detect", liquid ? "WET" : "DRY");
  delay(RESULT_MS > TILT_MS ? RESULT_MS - TILT_MS : 0);   // keep the result readable
}

/* ======================================================================= */
/*  LCD 16x2 (I2C, PCF8574 board) - small built-in driver, no extra library */
/* ======================================================================= */

const byte LCD_BACKLIGHT = 0x08, LCD_EN = 0x04, LCD_RS = 0x01;

void lcdWrite4(byte nibble, byte mode) {
  byte d = (nibble & 0xF0) | mode | LCD_BACKLIGHT;
  Wire.beginTransmission(lcdAddr); Wire.write(d | LCD_EN); Wire.endTransmission();
  delayMicroseconds(1);
  Wire.beginTransmission(lcdAddr); Wire.write(d & ~LCD_EN); Wire.endTransmission();
  delayMicroseconds(50);
}

void lcdSend(byte value, byte mode) {
  lcdWrite4(value & 0xF0, mode);
  lcdWrite4((value << 4) & 0xF0, mode);
}

void lcdCommand(byte c) {
  lcdSend(c, 0);
  if (c <= 0x02) delay(2);                // clear / home are slow
}

// Find the LCD (usually 0x27 or 0x3F) and set it up in 4-bit mode
void lcdBegin(bool report) {
  const byte tryFirst[] = { 0x27, 0x3F };
  for (byte i = 0; i < 2 && !lcdAddr; i++) {
    Wire.beginTransmission(tryFirst[i]);
    if (Wire.endTransmission() == 0) lcdAddr = tryFirst[i];
  }
  for (byte a = 0x20; a <= 0x3F && !lcdAddr; a++) {
    Wire.beginTransmission(a);
    if (Wire.endTransmission() == 0) lcdAddr = a;
  }
  if (!lcdAddr) {
    if (report) Serial.println(F("# LCD not found - check SDA -> A4, SCL -> A5, VCC -> 5V, GND"));
    return;
  }

  delay(50);
  lcdWrite4(0x30, 0); delay(5);
  lcdWrite4(0x30, 0); delayMicroseconds(150);
  lcdWrite4(0x30, 0);
  lcdWrite4(0x20, 0);                     // 4-bit mode
  lcdCommand(0x28);                       // 2 lines, 5x8 font
  lcdCommand(0x0C);                       // display on, no cursor
  lcdCommand(0x06);                       // left to right
  lcdCommand(0x01);                       // clear
  Serial.print(F("# LCD found at 0x"));
  Serial.println(lcdAddr, HEX);
}

void lcdLine(byte row, const char *text) {
  if (!lcdAddr) return;
  lcdCommand(0x80 | (row ? 0x40 : 0x00));
  bool ended = false;
  for (byte i = 0; i < 16; i++) {
    if (!ended && text[i] == 0) ended = true;
    lcdSend(ended ? ' ' : text[i], LCD_RS);
  }
}

void lcdShow(const char *top, const char *bottom) {
  lcdLine(0, top);
  lcdLine(1, bottom);
}

// Idle screen
void lcdIdle() {
  lcdShow("Smart Dustbin", "Place waste...");
}

// The MG996R keeps its signal for the whole tilt, so it holds the tray firmly
// while the waste slides off; it is released only once it is level again.
void tilt(bool left) {
  servoTo(left ? SERVO_LEFT : SERVO_RIGHT);
  delay(TILT_MS);
  servoTo(SERVO_CENTER);
  delay(300);
  servoRelease();
}

// Move the MG996R in small steps (a sudden full-speed jump of a big servo
// pulls a current spike that can reset the Arduino). Uses the MG996R's full
// 500-2500 us pulse range so 0-180 degrees really means 0-180 degrees.
int servoPos = SERVO_CENTER;

void servoAttach() {
  if (!tray.attached()) {
    tray.attach(SERVO_PIN, SERVO_MIN_US, SERVO_MAX_US);
    tray.write(servoPos);          // start from where it already is: no jump
    delay(20);
  }
}

void servoTo(int target) {
  target = constrain(target, 0, 180);
  servoAttach();
  int step = target > servoPos ? 2 : -2;
  while (abs(target - servoPos) > 1) {
    servoPos += step;
    if ((step > 0 && servoPos > target) || (step < 0 && servoPos < target)) servoPos = target;
    tray.write(servoPos);
    delay(SERVO_STEP_MS);
  }
  servoPos = target;
  tray.write(servoPos);
}

// Stop sending pulses (idle, tray level): the MG996R stops drawing holding current
void servoRelease() {
  tray.detach();
}

// Average of 8 readings; *spread = max - min
int readWater(int *spread) {
  long sum = 0;
  int lo = 1023, hi = 0;
  for (int i = 0; i < 8; i++) {
    int v = analogRead(WATER_PIN);
    sum += v;
    lo = min(lo, v);
    hi = max(hi, v);
    delay(15);
  }
  if (spread) *spread = hi - lo;
  return sum / 8;
}

int readWater() { return readWater(NULL); }

// While the sensor is empty, slowly follow its dry reading (it drifts)
void trackDryWater() {
  int spread = 0;
  int w = readWater(&spread);
  if (spread <= WATER_UNSTABLE) dryWater = (dryWater * 3 + w) / 4;
}

/* ---------- Learn the empty / dry readings ---------- */

void calibrate() {
  long v[9];
  int n = 0;
  for (int i = 0; i < 9; i++) {
    long cm = readUltrasonic();
    if (cm >= 2 && cm <= 200) v[n++] = cm;
    delay(60);
  }
  for (int i = 1; i < n; i++) {             // sort, take the middle value
    long k = v[i]; int j = i - 1;
    while (j >= 0 && v[j] > k) { v[j + 1] = v[j]; j--; }
    v[j + 1] = k;
  }
  emptyCm = n >= 5 ? v[n / 2] : 0;
  delay(500);                               // water sensor reads high right after power-up
  dryWater = readWater();
  waitingForRemoval = false;

  Serial.print(F("# Calibrated (water sensor EMPTY): U1 empty = "));
  if (emptyCm > 0) { Serial.print(emptyCm); Serial.print(F(" cm")); } else Serial.print(F("no echo"));
  Serial.print(F(", W1 dry = "));
  Serial.println(dryWater);
}

/* ---------- LEDs ---------- */

void setLeds(bool green, bool yellow) {
  greenOn = green;
  yellowOn = yellow;
  digitalWrite(LED_GREEN, green ? HIGH : LOW);
  digitalWrite(LED_YELLOW, yellow ? HIGH : LOW);
}

/* ---------- Self-test and commands (website buttons / Serial Monitor) ---------- */

void printSensors() {
  long cm = readUltrasonic();
  Serial.print(F("# U1 ultrasonic: "));
  if (cm > 0) { Serial.print(cm); Serial.print(F(" cm")); } else Serial.print(F("no echo"));
  Serial.print(F(" | W1 water: "));
  Serial.print(readWater());
  Serial.print(F(" (dry "));
  Serial.print(dryWater);
  Serial.print(F(") | LCD: "));
  if (lcdAddr) { Serial.print(F("0x")); Serial.println(lcdAddr, HEX); } else Serial.println(F("not found"));

  Serial.print(F("# I2C devices on A4/A5:"));
  byte found = 0;
  for (byte a = 1; a < 127; a++) {
    Wire.beginTransmission(a);
    if (Wire.endTransmission() == 0) { Serial.print(F(" 0x")); Serial.print(a, HEX); found++; }
  }
  Serial.println(found ? F("") : F(" none (check SDA -> A4, SCL -> A5, VCC -> 5V, GND)"));
}

void selfTest() {
  Serial.println(F("# --- Self-test: put waste on the water sensor (U1 drops, W1 rises if wet) ---"));
  for (int i = 0; i < 8; i++) { printSensors(); delay(700); }
  Serial.println(F("# LEDs: yellow then green"));
  setLeds(false, true);  delay(500);
  setLeds(true, false);  delay(500);
  setLeds(false, false);
  Serial.println(F("# Servo tilts LEFT (WET)"));
  tilt(true);
  Serial.println(F("# Servo tilts RIGHT (DRY)"));
  tilt(false);
  Serial.println(F("# --- Self-test done ---"));
}

void handleCommands() {
  if (!Serial.available()) return;
  String cmd = Serial.readStringUntil('\n');
  cmd.trim();
  cmd.toUpperCase();
  if (cmd == "TEST") {
    selfTest();
  } else if (cmd == "OPEN WET" || cmd == "TILT WET" || cmd == "LEFT") {
    Serial.println(F("# Servo tilts LEFT (WET)"));
    tilt(true);
  } else if (cmd == "OPEN DRY" || cmd == "TILT DRY" || cmd == "RIGHT") {
    Serial.println(F("# Servo tilts RIGHT (DRY)"));
    tilt(false);
  } else if (cmd == "SWEEP") {
    // Slow full sweep 0 -> 180 -> 90: easy to see if the servo moves at all
    Serial.println(F("# Servo sweep 0 -> 180 -> 90 (slow)"));
    servoTo(0);   delay(600);
    servoTo(180); delay(600);
    servoTo(SERVO_CENTER);
    servoRelease();
    Serial.println(F("# Servo sweep done"));
  } else if (cmd == "SENSORS") {
    printSensors();
  } else if (cmd == "CAL") {
    lcdShow("Calibrating...", "Keep sensor dry");
    calibrate();
    lcdIdle();

  } else if (cmd == "PING") {
    sendLine("status", "");
  }
}

/* ---------- Output to the website: one JSON object per line ---------- */
// {"t":"detect","c":"WET","g":0,"y":1,"d":9,"w":512,"e":12,"z":270}

void sendLine(const char *type, const char *cls) {
  Serial.print(F("{\"t\":\""));  Serial.print(type);
  Serial.print(F("\",\"c\":\"")); Serial.print(cls);
  Serial.print(F("\",\"g\":"));   Serial.print(greenOn ? 1 : 0);
  Serial.print(F(",\"y\":"));     Serial.print(yellowOn ? 1 : 0);
  Serial.print(F(",\"d\":"));     Serial.print(readUltrasonic());   // U1 cm (0 = no echo)
  Serial.print(F(",\"w\":"));     Serial.print(readWater());        // W1 0..1023
  Serial.print(F(",\"e\":"));     Serial.print(emptyCm);            // U1 when empty
  Serial.print(F(",\"z\":"));     Serial.print(dryWater);           // W1 when dry
  Serial.println(F("}"));
}
