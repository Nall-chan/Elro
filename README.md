[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)]()
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/Elro/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Elro/actions)
[![Run Tests](https://github.com/Nall-chan/Elro/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Elro/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)  

# ELRO <!-- omit in toc -->

Symcon-Library für den USB-Stick ELRO HE853 bzw. AB600 zum Schalten und Dimmen von 433-MHz-Funkaktoren.  

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [Vorbemerkungen](#vorbemerkungen)
  - [Zur Library](#zur-library)
  - [Zur Integration von Geräten](#zur-integration-von-geräten)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltene Module](#4-enthaltene-module)
  - [ELRO Schalter (DIP)](#elro-schalter-dip)
  - [AB600 / Intertechno Schalter (RS)](#ab600--intertechno-schalter-rs)
  - [FLS 100 Schalter (RS)](#fls-100-schalter-rs)
  - [REV Schalter (RS)](#rev-schalter-rs)
  - [Intertechno Generic](#intertechno-generic)
  - [ELRO Schalter (selbstlernend)](#elro-schalter-selbstlernend)
  - [ELRO Dimmer (selbstlernend)](#elro-dimmer-selbstlernend)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

Direkte Anbindung des USB-Sticks ELRO HE853 bzw. AB600 an Symcon, um 433-MHz-Aktoren zu steuern:

- ELRO (und baugleiche) Schaltaktoren mit DIP-Schaltern
- Intertechno, REV und FLS 100 Schaltaktoren mit Drehschaltern (RS = Rotary Switch)
- Schaltaktoren, deren Intertechno-Code bekannt ist (Generic)
- Selbstlernende ELRO / Home Easy Schaltaktoren und Dimmer

## Vorbemerkungen

### Zur Library

Der Stick sendet nur, er empfängt keine Rückmeldung der Aktoren. Die Statusvariablen zeigen deshalb den zuletzt gesendeten Befehl und nicht den tatsächlichen Zustand des Aktors. Schaltet jemand den Aktor per Fernbedienung oder direkt am Gerät, bekommt Symcon das nicht mit.

Der Stick wiederholt jedes Telegramm selbst mehrfach und ist dabei je nach Protokoll etwa 0,3 bis 0,7 Sekunden beschäftigt. Die Statusvariable wechselt daher erst, wenn der Stick mutmaßlich fertig gesendet hat.

Der Stick beherrscht mehrere Funkprotokolle. Die Library nutzt zwei davon:

- **Intertechno-Code** für Aktoren mit DIP- oder Drehschaltern und für Intertechno Generic.
- **AnBan** für selbstlernende ELRO / Home Easy Aktoren und Dimmer.

> [!NOTE]
> Die Module für selbstlernende Aktoren und Dimmer sind aus der Hersteller-Software des Sticks abgeleitet. Geprüft sind Anlernen, Schalten und Dimmzyklus mit dem Steckdosen-Dimmer HE878; Dimmen in festen Stufen ist noch nicht mit einem echten Gerät getestet.

### Zur Integration von Geräten

**USB-Stick einrichten:**

1. Stick an dem System anschließen, auf dem Symcon läuft.
2. Im Objektbaum über `Objekt hinzufügen` → `Instanz hinzufügen` eine Instanz vom Typ [`HID`](https://www.symcon.de/en/service/documentation/module-reference/io/hid/) anlegen.
3. In der Konfiguration der HID-Instanz den USB-Stick auswählen (er meldet sich als `ABLOCK: CK?RFController[…]`) und `HID Gerät öffnen` aktivieren.
4. Übernehmen.

Die Geräte-Instanzen schlagen beim Anlegen die HID-Instanz als übergeordnete Instanz vor. Mehrere Aktoren können sich eine HID-Instanz teilen.

**Welches Modul passt zu meinem Gerät?**  
Baugleiche 433-MHz-Aktoren werden unter vielen Namen verkauft. Entscheidend ist daher, wie die Adresse am Gerät eingestellt wird:

| Am Gerät                                                    | Modul                                                                  |
| :---------------------------------------------------------- | :--------------------------------------------------------------------- |
| 10 DIP-Schalter                                             | [ELRO Schalter (DIP)](ELROSwitchDIP/)                                  |
| Zwei Drehschalter: Buchstabe A–P und Zahl 1–16              | [AB600 / Intertechno Schalter (RS)](ELROSwitchRS/)                     |
| Zwei Drehschalter: römische Ziffer I–IV und Ziffer 1–4      | [FLS 100 Schalter (RS)](ELROSwitchRS2/)                                |
| Zwei Drehschalter: Buchstabe A–D und Ziffer 1–3             | [REV Schalter (RS)](ELROSwitchRS3/)                                    |
| Intertechno-Code bekannt (z. B. aus einem Mitschnitt)       | [Intertechno Generic](ELROSwitchGen/)                                  |
| Keine Schalter, nur Anlerntaste (selbstlernend)             | Zuerst eine DIP- oder Drehschalter-Instanz (siehe unten), danach [ELRO Schalter (selbstlernend)](ELROSwitchAnBan/) |
| Selbstlernender Dimmer                                      | [ELRO Dimmer (selbstlernend)](ELRODimmerAnBan/)                        |

**Selbstlernende Aktoren mit DIP- oder Drehschalter-Instanzen:**  
Viele selbstlernende Aktoren verstehen auch den Intertechno-Code. Dazu eine DIP- oder Drehschalter-Instanz mit einer ausgedachten Adresse anlegen, den Aktor in den Anlernmodus versetzen und ihn in Symcon einmal ein- und ausschalten. Funktioniert das nicht, mit einem anderen Instanz-Typ oder dem Modul für selbstlernende Aktoren wiederholen.

## 2. Voraussetzungen

- Symcon 9.0 oder neuer
- USB-Stick ELRO HE853 bzw. AB600
- Ein freier USB-Anschluss an dem System, auf dem Symcon läuft

## 3. Software-Installation

Über den Module Store in Symcon die Library `ELRO` hinzufügen.  

![Module Store](imgs/install.png)

## 4. Enthaltene Module

Alle Geräte-Module stehen beim Anlegen einer Instanz unter dem Hersteller `ELRO` bzw. über den Schnellfilter `ELRO`.

![Instanz hinzufügen](imgs/create.png)

### [ELRO Schalter (DIP)](ELROSwitchDIP/)

Schaltaktoren von ELRO und baugleiche Geräte, deren Adresse über 10 DIP-Schalter eingestellt wird.

### [AB600 / Intertechno Schalter (RS)](ELROSwitchRS/)

Schaltaktoren von Intertechno und das ELRO AB600-System mit zwei Drehschaltern (Buchstabe A–P, Zahl 1–16).

### [FLS 100 Schalter (RS)](ELROSwitchRS2/)

Schaltaktoren vom Typ FLS 100 mit zwei Drehschaltern (römische Ziffer I–IV, Ziffer 1–4).

### [REV Schalter (RS)](ELROSwitchRS3/)

Schaltaktoren von REV mit zwei Drehschaltern (Buchstabe A–D, Ziffer 1–3).

### [Intertechno Generic](ELROSwitchGen/)

Schaltaktoren, deren Intertechno-Code bekannt ist: Adresse sowie EIN- und AUS-Code werden direkt eingetragen.

### [ELRO Schalter (selbstlernend)](ELROSwitchAnBan/)

Selbstlernende Schaltaktoren von ELRO / Home Easy (Protokoll AnBan). Der Aktor lernt einen frei gewählten Gerätecode.

### [ELRO Dimmer (selbstlernend)](ELRODimmerAnBan/)

Selbstlernende Dimmer von ELRO / Home Easy (Protokoll AnBan), je nach Gerät mit 8 Helligkeitsstufen oder per Dimmzyklus (z. B. HE878).

## 5. Anhang

### 1. GUID der Module

| Modul                             | Typ   | GUID                                   |
| :-------------------------------- | :---- | :------------------------------------- |
| ELRO Schalter (DIP)               | Gerät | {49575274-BD5B-4FE1-AF7B-D98F2566BFE0} |
| AB600 / Intertechno Schalter (RS) | Gerät | {4334935A-A711-45F8-AE9D-FED61A118ABF} |
| FLS 100 Schalter (RS)             | Gerät | {006FF555-940D-40DE-B9B5-CDBE22C0828D} |
| REV Schalter (RS)                 | Gerät | {7AC6EBE8-8AC9-43F8-930F-0813D10F52C2} |
| Intertechno Generic               | Gerät | {C336B7C1-0F32-4601-B5ED-376546FC1779} |
| ELRO Schalter (selbstlernend)     | Gerät | {119601F9-8F64-43C0-9414-5F29A9CDDF9A} |
| ELRO Dimmer (selbstlernend)       | Gerät | {1DC3DF3B-F89A-4DF6-B4EF-BED02201C556} |

### 2. Changelog

**Version 6.01:**  

> [!IMPORTANT]
>
> - ELRO Dimmer (selbstlernend): Bei Dimmern ohne feste Stufen (z. B. HE878) startet bzw. stoppt jedes Einschalten bei bereits eingeschaltetem Dimmer den Dimmzyklus. Das ist ein Verhalten des Dimmers.
> - ELRO Dimmer (selbstlernend): Die Statusvariable „Helligkeit“ enthält jetzt die Dimmstufe `0`–`8` statt eines Prozentwerts; die Visualisierungen zeigen weiterhin Prozent. Skripte und Ablaufpläne, die die Variable per `RequestAction` mit Prozentwerten schalten oder ihren Wert lesen, auf Stufen umstellen.

**Neue Funktionen und Aktionen:**  

- ELRO Dimmer (selbstlernend): `ELRO_SendDimCycle` (Dimmzyklus starten/stoppen)  

**Neue Statusvariablen:**  

- ELRO Dimmer (selbstlernend): „Dimmen“ (Dimmzyklus starten/stoppen)  

**Geändertes Verhalten:**  

- ELRO Dimmer (selbstlernend): Neue Einstellung „Dimmer kennt feste Dimmstufen“. Abgewählt (z. B. für den HE878) entfällt die Statusvariable „Helligkeit“, Stufenbefehle werden abgelehnt.  

**Version 6.00:**  

> [!IMPORTANT]
>
> - Benötigt Symcon 9.0 oder neuer.
> - Die Statusvariable wechselt erst, wenn der Stick mutmaßlich fertig gesendet hat (je Sende-Zyklus ca. 0,7 Sekunden bzw. 0,3 Sekunden bei selbstlernenden Aktoren). Skripte, die direkt nach `ELRO_SendSwitch` den Wert der Statusvariable lesen, erhalten noch den alten Zustand. `ELRO_SendSwitch` liefert weiterhin sofort `true` bzw. `false`.

**Neue Module:**  

- [ELRO Schalter (selbstlernend)](ELROSwitchAnBan/): Selbstlernende Schaltaktoren von ELRO / Home Easy.  
- [ELRO Dimmer (selbstlernend)](ELRODimmerAnBan/): Selbstlernende Dimmer von ELRO / Home Easy mit 8 Helligkeitsstufen.  

**Neue Funktionen und Aktionen:**  

- ELRO Dimmer (selbstlernend): `ELRO_SendDim`  

**Geändertes Verhalten:**  

- Beim Anlegen einer Instanz wird die HID-Instanz mit dem USB-Stick als übergeordnete Instanz vorgeschlagen.  
- Die Statusvariable neuer Instanzen heißt „Status“. Bestehende Variablen behalten ihren Namen.  
- Intertechno Generic: Ein ungültiger Code setzt den Instanzstatus „Ungültiger Code“, Senden wird abgelehnt.  

**Fehlerbehebungen:**  

- Intertechno Generic: Codes mit kleinem `f` oder falscher Länge führten zu einem PHP-Fehler.  
- Fehlermeldungen beim Schalten erscheinen ohne Dateiname und Zeilennummer.  

**Version 5.21:**  
Neu: Release für Symcon 8.1  

**Version 5.2:**  
Neu: Release für Symcon 5.1 und den Module Store  

**Version 5.00:**  
Neu: Modul intern umgebaut  
Fix: Konfigurationsformulare nutzen durchgängig caption als Ersatz für label.  

**Version 2.04:**  
Fixes für Symcon 5.0  

**Version 2.03:**  
Neu: Übersetzungen für Symcon 4.3  

**Version 2.02:**  
Neu: Intertechno Generic Gerät  
Fix: DIP Schalter wurden falsch ausgewertet.  
Fix: RS2 Instanz (REV Schalter) wurde Nummer 3 falsch ausgewertet.  

**Version 2.01:**  
Fix: Workaround für Symcon 4  

**Version 2.00:**  
Neu: Umsetzung für Symcon 4  

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 6. Lizenz

[Custom NC-SA](LICENSE)  
