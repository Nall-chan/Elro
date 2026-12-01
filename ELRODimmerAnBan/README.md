[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)]()
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)

# ELRO Dimmer (selbstlernend) <!-- omit in toc -->

Schaltet und dimmt selbstlernende 433-MHz-Dimmer von ELRO / Home Easy (Protokoll AnBan), je nach Gerät in 8 Helligkeitsstufen oder per Dimmzyklus. Der Dimmer lernt einen frei gewählten Gerätecode.  

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Schalten des Dimmers über die Statusvariable „Status“ oder `ELRO_SendSwitch`.
- Dimmen in 8 Stufen über die Statusvariable „Helligkeit“ oder `ELRO_SendDim` (Dimmer mit festen Stufen).
- Dimmen per Dimmzyklus über die Statusvariable „Dimmen“ oder `ELRO_SendDimCycle` (Dimmer ohne feste Stufen, z. B. HE878): Starten lässt die Helligkeit langsam auf- und abschwellen, Stoppen hält sie an. Der HE878 merkt sich diese Helligkeit und schaltet beim nächsten Einschalten wieder mit ihr ein.
- Der Aktor meldet seinen Zustand nicht zurück. Die Statusvariablen zeigen den zuletzt gesendeten Befehl.

**Welches Dimmverfahren?**  
Den Dimmer einschalten und „Helligkeit“ auf einen niedrigen Wert setzen. Wird die Lampe dunkler, kennt der Dimmer feste Stufen. Geht sie auf volle Helligkeit oder bleibt unverändert, in der Instanz „Dimmer kennt feste Dimmstufen“ abwählen und „Dimmen“ verwenden. Die Statusvariable „Helligkeit“ wird dann gelöscht, Stufenbefehle werden abgelehnt.

> [!NOTE]
> Geprüft mit dem Steckdosen-Dimmer HE878: Anlernen, Schalten und Dimmzyklus. Dimmer mit festen Stufen sind aus der Hersteller-Software des Sticks abgeleitet und noch nicht mit einem echten Gerät getestet.

> [!WARNING]
> Bei Dimmern mit Dimmzyklus startet bzw. stoppt **jedes** Einschalten bei bereits eingeschaltetem Dimmer den Dimmzyklus, auch aus Skripten und Ablaufplänen. Vor dem Einschalten daher den Status prüfen, wenn die Helligkeit erhalten bleiben soll.

## 2. Voraussetzungen

- Symcon 9.0 oder neuer
- USB-Stick ELRO HE853 bzw. AB600, eingerichtet als HID-Instanz (siehe [Haupt-README](../README.md#zur-integration-von-geräten))

## 3. Software-Installation

Über den Module Store in Symcon die Library `ELRO` hinzufügen, siehe [Haupt-README](../README.md#3-software-installation).  

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul `ELRO Dimmer (selbstlernend)` unter dem Hersteller `ELRO` bzw. über den Schnellfilter `ELRO` zu finden.  
Als übergeordnete Instanz die HID-Instanz mit dem USB-Stick wählen.  

![Instanz hinzufügen](../imgs/create.png)

1. Einen Gerätecode wählen, den kein anderer Aktor nutzt, und in der Instanz eintragen.
2. Den Dimmer in den Anlernmodus versetzen (siehe Anleitung des Dimmers).
3. Den Dimmer in Symcon einmal einschalten.

Mehrere Aktoren mit demselben Gerätecode werden immer gemeinsam geschaltet.

![Konfiguration](imgs/config.png)

**Konfigurationsseite:**

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| :---------- | :--- | :-- | :----------- | :----------- |
| Gerätecode | DeviceCode | integer | 1 | Gerätecode 0–65535, den der Dimmer anlernt |
| Sende-Zyklen | Repeat | integer | 2 | Wie oft die Telegramme gesendet werden (1–4). Der Stick wiederholt jedes Telegramm zusätzlich selbst. |
| Dimmer kennt feste Dimmstufen | HasDimLevels | boolean | true | `false` für Dimmer ohne feste Stufen (z. B. HE878): Die Statusvariable „Helligkeit“ wird gelöscht, `ELRO_SendDim` akzeptiert nur noch `0` (AUS). Gedimmt wird über „Dimmen“. |

**Eigenschaften per Skript setzen:**

```php
IPS_SetProperty(12345, 'DeviceCode', 4711);
IPS_ApplyChanges(12345);
```

**Instanzstatus:**

| Status | Bedeutung |
| :----- | :-------- |
| 102 | Aktiv |
| 201 | Ungültiger Gerätecode: erlaubt sind 0 bis 65535. |

## 5. Statusvariablen

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| STATE | Status | boolean | Zuletzt gesendeter Schaltbefehl (`true` = EIN). Wechselt nach der Sendedauer des Sticks (ca. 0,3 Sekunden je Sende-Zyklus). |
| INTENSITY | Helligkeit | integer | Zuletzt gesendete Dimmstufe `0`–`8` (nur Dimmer mit festen Stufen). Die Visualisierungen zeigen sie als Prozentwert (z. B. Stufe 4 = 50 %). `0` schaltet aus. Einschalten ohne Stufe lässt den Wert unverändert. |
| DIM_CYCLE | Dimmen | integer | Dimmzyklus, nur Dimmer ohne feste Stufen: `0` = Stoppen, `1` = Starten. Zeigt den zuletzt gesendeten Befehl. Ist der Wert bereits gesetzt, wird nichts gesendet. Ausschalten setzt ihn auf `0`. |

## 6. Visualisierung

### Kachel Visualisierung

![Kachel Visualisierung](imgs/tile_instance.png)

![Kachel Visualisierung](imgs/tile_list.png)

### WebFront Visualisierung

![WebFront Visualisierung](imgs/webfront.png)

Das klassische WebFront zeigt die Font-Awesome-Symbole der Statusvariablen nicht an.

## 7. PHP-Befehlsreferenz

```php
bool ELRO_SendSwitch(integer $InstanzID, bool $Status);
```

Schaltet den Aktor ein (`true`) oder aus (`false`).

- `$InstanzID`: ID der Geräte-Instanz.
- `$Status`: `true` = EIN, `false` = AUS.
- Rückgabe: `true`, wenn die Telegramme an den Stick übergeben wurden. Ob der Aktor tatsächlich geschaltet hat, meldet er nicht zurück. Bei `false` wird die Ursache als Fehlermeldung ausgegeben (keine aktive HID-Instanz, ungültige Adresse, Fehler beim Senden).
- Die Statusvariable folgt erst nach der Sendedauer des Sticks.

**Beispiel:**

```php
// Einschalten
ELRO_SendSwitch(12345, true);

// Ausschalten und Ergebnis auswerten
if (!ELRO_SendSwitch(12345, false)) {
    echo 'Befehl konnte nicht gesendet werden.';
}
```

```php
bool ELRO_SendDim(integer $InstanzID, integer $Stufe);
```

Dimmt auf eine der 8 Helligkeitsstufen.

- `$InstanzID`: ID der Geräte-Instanz.
- `$Stufe`: `1` bis `8`, `0` schaltet aus. Andere Werte werden mit einer Fehlermeldung abgelehnt. Welche Stufe die hellste ist, ist noch nicht an einem Gerät geprüft (vermutlich `8`). Dimmer ohne feste Stufen (z. B. HE878) schalten bei einer Stufe nur auf volle Helligkeit; ist „Dimmer kennt feste Dimmstufen“ abgewählt, werden Stufen `1` bis `8` mit einer Fehlermeldung abgelehnt.
- Rückgabe wie bei `ELRO_SendSwitch`.

**Beispiel:**

```php
// Auf Stufe 4 dimmen (Anzeige 50 %)
ELRO_SendDim(12345, 4);
```

```php
bool ELRO_SendDimCycle(integer $InstanzID);
```

Startet bzw. stoppt den Dimmzyklus (Dimmer ohne feste Stufen, z. B. HE878). Gesendet wird ein EIN-Telegramm: Bei eingeschaltetem Dimmer startet das erste den Zyklus, das nächste stoppt ihn.

- `$InstanzID`: ID der Geräte-Instanz.
- Rückgabe wie bei `ELRO_SendSwitch`. Ist der Dimmer laut Statusvariable aus, wird nichts gesendet und eine Fehlermeldung ausgegeben.

**Beispiel:**

```php
// Dimmzyklus starten, nach 3 Sekunden anhalten
ELRO_SendDimCycle(12345);
sleep(3);
ELRO_SendDimCycle(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

## 9. Anhang

### 1. Changelog

[Changelog der Library](../README.md#2-changelog)

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 10. Lizenz

[Custom NC-SA](../LICENSE)  
