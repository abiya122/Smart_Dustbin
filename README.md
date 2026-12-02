# Smart Dustbin Monitoring System

**An Interactive Web-Based Monitoring Interface for an Arduino-Based Smart Dustbin with Automated Wet and Dry Waste Classification**

IT 114 – Advanced Human Computer Interaction · Caraga State University – Cabadbaran Campus
Group members: Francis Dean M. Requioma (Group Leader), Ede Abegil C. Saubon, Rica Gin A. Mojado

## System Description

Waste is placed on a water-sensor tray. An HC-SR04 ultrasonic sensor (U1) notices that something is there,
the water sensor (W1) decides **WET** (liquid present) or **DRY** (no liquid), and an MG996R servo tilts the
tray **left** into the wet bin or **right** into the dry bin. A 16x2 I2C LCD and a yellow (wet) or green (dry)
LED show the result at the bin. The Arduino Uno sends each result as one JSON line over USB; the browser
(Web Serial, Chrome or Edge) posts it to a PHP + MySQL backend, and the web dashboard shows every sort live
with history, analytics, alerts and settings.

End-to-end flow: **sensor → microcontroller → actuator → web interface → feedback to the user.**

## Hardware Components

| Component | Qty | Purpose | Est. cost (₱) |
|---|---|---|---|
| Arduino Uno R3 | 1 | Reads the sensors, decides WET / DRY, drives the outputs, sends data over USB | 400 |
| USB cable (A to B) | 1 | Links the Arduino to the web server computer | included |
| HC-SR04 ultrasonic sensor (U1) | 1 | Detects that waste is on the tray | 120 |
| Water sensor (W1) | 1 | Senses liquid: liquid = WET, none = DRY | 150 |
| MG996R servo (S1) | 1 | Tilts the tray left (wet) or right (dry) | 289 |
| LCD 16x2 with I2C module (L1) | 1 | Shows "WET waste → LEFT bin" or "DRY waste → RIGHT bin" | 250 |
| Yellow LED + 220 Ω resistor | 1 | Lights when waste is WET | 6 |
| Green LED + 220 Ω resistor | 1 | Lights when waste is DRY | 6 |
| Breadboard | 1 | Connects the components | 223 |
| Jumper wires | 1 set | Connect sensors and outputs to the Arduino | 250 |
| 5–6 V / 2 A power supply (4x AA or adapter) | 1 | Separate power for the MG996R servo (shared ground) | 211 |
| Two bins and tray | 1 set | Wet bin on the LEFT, dry bin on the RIGHT | free (recycled) |
| **Total** | | | **1,905** |

Wiring diagram: [docs/figure2_wiring.png](docs/figure2_wiring.png)

## User Interface: Figma Design and Final Screens

Figma file: https://www.figma.com/design/HEETEe1ETb3GHLMCHMb6oz/SMART_DUSTBIN_UI

| Screen | Figma design (Weeks 2–3) | Final interface |
|---|---|---|
| Landing | ![Figma landing](docs/figma/figma_landing_hero.jpg) | ![Final landing](docs/ui_screens/6_landing.png) |
| Landing (features) | ![Figma features](docs/figma/figma_landing_features.jpg) | — (replaced by Wet & Dry, How it works, Hardware sections) |
| Login | ![Figma login](docs/figma/figma_login.jpg) | ![Final login](docs/ui_screens/7_login_final.png) |
| Dashboard | ![Figma dashboard](docs/figma/figma_dashboard.jpg) | ![Final dashboard](docs/ui_screens/1_dashboard.png) |

Other final screens: [Settings / Control](docs/ui_screens/2_settings.png) ·
[History](docs/ui_screens/3_history.png) · [Alerts](docs/ui_screens/4_alerts.png) ·
[Analytics](docs/ui_screens/5_analytics.png)

### Changes from the Figma design and why

| Figma design → Final interface | Why (HCI / UCD principle) |
|---|---|
| Wet / dry bin capacity bars → removed; each bin shows today's count | The hardware does not measure fill level; show only what the system really knows |
| Static LED Indicators and Communication cards → live sorter animation + Device card | Feedback and mapping (Norman): the screen mirrors the real tray and LED |
| "System ONLINE" text → **Connect Arduino** button with online / offline badge | The Uno has no WiFi, so the browser connects over USB (Web Serial); clear signifier |
| Alerts in the sidebar → bell with unread-count badge on every page | Visibility of system status; recognition rather than recall |
| Login: green bin left, yellow right; "Username / Email" → yellow (wet) left, green (dry) right; Username; Show password | Consistency and mapping with the real bins; accounts have no email; error prevention |
| Landing copy about bin capacity and item names → Wet & Dry guide, How it works, Hardware | Matches the real system; helps users unsure which bin is correct (persona insight) |

## Folder Structure

```
IT-114-PROJECT/
├── index.php                  Entry point → redirects to landing.php
├── landing.php                Public landing page (shown first)
├── login.php                  Sign-in page
├── config/
│   └── database.php           PDO database connection + constants
├── includes/
│   ├── functions.php          Helpers (JSON, settings, device status, auth)
│   ├── icons.php              Inline SVG icon set
│   ├── head.php               Shared <head> (font, CSS, theme)
│   ├── access.php             BASE_URL detection + page metadata
│   ├── auth.php               Session guard (require_login)
│   ├── header.php             Layout top: sidebar + topbar
│   └── footer.php             Layout bottom + scripts
├── pages/
│   ├── dashboard.php          Live sorter animation, today's wet/dry, bins, recent activity
│   ├── history.php            Full detection history (date + wet/dry filters, CSV, live)
│   ├── analytics.php          Wet vs dry charts (today / 7 days / 30 days)
│   ├── alerts.php             Notifications list
│   └── settings.php           Device info, appearance, account
├── api/
│   ├── login.php / logout.php Session
│   ├── dashboard.php          GET live monitoring data
│   ├── analytics.php          GET stats + chart data (?range=today|week|month)
│   ├── history.php            GET records (filters + pages) / POST delete (admin)
│   ├── history-export.php     GET CSV download of the filtered history
│   ├── device-usb.php         POST lines read from the Arduino over USB
│   ├── alerts.php             GET list (?status&limit) / POST create
│   ├── alerts-marker.php      POST mark alerts read
│   ├── settings.php           GET device / system info
│   └── arduino/
│       └── data.php           Hardware ingestion (device key)
├── assets/
│   ├── css/style.css          Minimalist design system (light + dark)
│   └── js/app.js              Frontend logic (fetch, charts, polling)
├── database/
│   └── smart_dustbin.sql      Schema + seed data (phpMyAdmin import)
├── docs/
│   ├── figma/                 Figma prototype screens (Weeks 2–3)
│   ├── ui_screens/            Final interface screenshots
│   └── figure2_wiring.png     Wiring diagram
└── hardware/
    ├── smart_dustbin_usb/
    │   └── smart_dustbin_usb.ino   Arduino Uno sketch (USB)
    └── bridge/
        └── smart_dustbin_bridge.ps1  Backup USB bridge (PowerShell)
```

## Requirements

- PHP 7.4+ with PDO MySQL extension
- MySQL / MariaDB
- XAMPP / WAMP / LAMP recommended

## Setup

1. **Create the database**
   - Open phpMyAdmin and import `database/smart_dustbin.sql`, **or**
   - Run `mysql -u root -p smart_dustbin < database/smart_dustbin.sql`

2. **Configure the database connection**
   - Edit `config/database.php` and set your `DB_USER` / `DB_PASS`.

3. **Serve the project**
- Copy the folder into `htdocs` (XAMPP). A junction already links
      `C:\xampp\htdocs\IT-114-PROJECT` to this project folder, so open
      **`http://localhost/IT-114-PROJECT/`** (redirects to the landing page, then `login.php`)
   - The default **admin** account is created automatically on first login attempt:
     - Username: `admin`
     - Password: `admin123`

4. **Connect the hardware (USB)**
   - Open `hardware/smart_dustbin_usb/smart_dustbin_usb.ino` in the Arduino IDE
     (or copy it from **Settings → Arduino code**), choose *Arduino Uno*, Upload.
   - Close the Serial Monitor, open the dashboard in **Chrome or Edge**, click
     **Connect Arduino** and pick the port once. After that the site connects by
     itself whenever the USB cable is plugged in, and shows offline when unplugged.
   - The Arduino sends one JSON line per event over USB, e.g.
     `{"t":"detect","c":"WET","wet":40,"dry":-1,"g":0,"y":1}`; the page forwards it
     to `api/device-usb.php`. (`api/arduino/data.php` remains for a WiFi module.)
   - The sensors only know **WET** or **DRY** — item names are not detected.

## Simulating Hardware (No Arduino)

Until the device is connected, post manual readings so the dashboard updates:

```bash
curl -G "http://localhost/IT-114-PROJECT/api/arduino/data.php" \
  --data-urlencode "key=SMARTDUSTBIN2026" \
  --data-urlencode "classification=WET" \
  --data-urlencode "detected_item=banana peel" \
  --data-urlencode "green_led=off" \
  --data-urlencode "yellow_led=on"
```

The dashboard checks for new detections every 1.5 seconds and animates each one
(item drops, the correct bin opens, its LED lights up) automatically.

## Sensors and servo

There is **one** ultrasonic sensor (U1). It is mounted low beside the water sensor, angled down at it, and only detects that waste is there (its reading changes from the empty value it learns at power-on, 5 times in a row); the water sensor decides WET or DRY.

| ID | Mounted at                    | Job                         | Pins             |
|----|-------------------------------|-----------------------------|------------------|
| U1 | Low beside the water sensor   | Detects waste placed on it  | TRIG D2, ECHO D3 |
| S1 | Servo under the tray          | Tilts LEFT = wet, RIGHT = dry | SIGNAL D9      |

Water sensor (W1) signal (S / AO) goes to A0, VCC to 5V, GND to GND. One servo (S1, D9) tilts the tray: wet waste slides to the **left** bin, dry waste to the **right** bin. If it tilts the wrong way, swap the values of `SERVO_LEFT` (150) and `SERVO_RIGHT` (30) in the sketch.

To check the sensors, click **Run self-test** in Settings (or type `TEST` in the
Serial Monitor at 9600 baud). Put something on the water sensor: the U1 reading
changes from its empty value, and the W1 water number rises when the item is wet. The item is WET when the W1 number moves at least `LIQUID_CHANGE` (default 80)
away from the dry number — up or down, depending on the sensor type.

## Colors

| Waste | Bin color | LED    |
|-------|-----------|--------|
| WET   | Yellow    | Yellow |
| DRY   | Green     | Green  |
