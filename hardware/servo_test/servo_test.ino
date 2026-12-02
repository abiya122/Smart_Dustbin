/*
 * SERVO TEST — upload this ALONE to check if the servos work.
 * (Upload smart_dustbin_usb.ino again when you are done.)
 *
 * What it does: tilts the servo on D9 LEFT (wet), back to the middle,
 * RIGHT (dry), back to the middle — forever — and prints each step in the
 * Serial Monitor (9600).
 *
 * WIRING (servo has 3 wires):
 *   Orange / yellow -> D9
 *   MG996R: red -> external 5-6 V supply (+), brown -> supply (-),
 *           and supply (-) also to an Arduino GND pin (shared ground).
 *           The Arduino 5V pin is too weak for an MG996R.
 *   SG90 (small blue servo) can use red -> Arduino 5V, brown -> GND.
 *
 * Board must be "Arduino Uno" (IDE shows "Maximum is 32256 bytes").
 *
 * If a servo does NOT move here, it is a wiring or power problem, not the
 * dustbin code. See the checklist at the bottom of this file.
 */

#include <Servo.h>

Servo tray;   // one servo on D9: LEFT = wet, RIGHT = dry

void setup() {
  Serial.begin(9600);
  tray.attach(9, 500, 2500);   // MG996R full pulse range (500-2500 us)
  tray.write(90);
  delay(500);
  pinMode(LED_BUILTIN, OUTPUT);
  Serial.println(F("Servo test started. The tray should tilt left, center, right, center."));
}

void loop() {
  Serial.println(F("Tilt LEFT (wet) -> 150"));
  digitalWrite(LED_BUILTIN, HIGH);
  tray.write(150);
  delay(1500);
  Serial.println(F("Center -> 90"));
  tray.write(90);
  digitalWrite(LED_BUILTIN, LOW);
  delay(1000);

  Serial.println(F("Tilt RIGHT (dry) -> 30"));
  digitalWrite(LED_BUILTIN, HIGH);
  tray.write(30);
  delay(1500);
  Serial.println(F("Center -> 90"));
  tray.write(90);
  digitalWrite(LED_BUILTIN, LOW);
  delay(1000);
}

/*
 * CHECKLIST if a servo does not move
 *  1. The small "L" LED on the Arduino blinks with each move? If not, the
 *     sketch did not upload — check Board = Arduino Uno and the COM port.
 *  2. Signal wire (orange/yellow) is on D9 (the "~9" pin on the digital
 *     header) — not on the ANALOG row.
 *  3. MG996R must be on its own 5-6 V / 2 A+ supply (4x AA or adapter):
 *     red -> supply +, brown -> supply -, supply - -> Arduino GND.
 *     Without the shared GND wire the servo ignores the signal.
 *  4. Servo only buzzes / twitches, or the board restarts when it moves:
 *     still not enough power — use fresh batteries or a stronger adapter.
 *  5. Jumper wires on a breadboard often lose contact — press them in or
 *     connect the servo straight to the Arduino pins.
 *  6. Swap the two servos: if the problem moves with the servo, that servo
 *     is broken (SG90 gears strip easily).
 */
