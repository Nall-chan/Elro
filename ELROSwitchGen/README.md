[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)]()
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FElro%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)

# Intertechno Generic <!-- omit in toc -->

Schaltet 433-MHz-Aktoren, deren Intertechno-Code bekannt ist. Adresse sowie EIN- und AUS-Code werden direkt als Tri-State-Code aus `0`, `1` und `F` eingetragen.  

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

- Schalten des Aktors über die Statusvariable „Status“ oder `ELRO_SendSwitch`.
- Der Aktor meldet seinen Zustand nicht zurück. Die Statusvariable zeigt den zuletzt gesendeten Befehl.

## 2. Voraussetzungen

- Symcon 9.0 oder neuer
- USB-Stick ELRO HE853 bzw. AB600, eingerichtet als HID-Instanz (siehe [Haupt-README](../README.md#zur-integration-von-geräten))

## 3. Software-Installation

Über den Module Store in Symcon die Library `ELRO` hinzufügen, siehe [Haupt-README](../README.md#3-software-installation).  

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul `Intertechno Generic` unter dem Hersteller `ELRO` bzw. über den Schnellfilter `ELRO` zu finden.  
Als übergeordnete Instanz die HID-Instanz mit dem USB-Stick wählen.  

![Instanz hinzufügen](../imgs/create.png)

Den Intertechno-Code des Aktors eintragen. Wie sich der Code aus Haus- und Gerätecode ergibt, beschreibt das FHEM-Wiki: [Intertechno Code Berechnung](https://wiki.fhem.de/wiki/Intertechno_Code_Berechnung).

![Konfiguration](imgs/config.png)

**Konfigurationsseite:**

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| :---------- | :--- | :-- | :----------- | :----------- |
| Intertechno Code (10 Zeichen aus '0', '1' und 'F') | Code | string | 0000000000 | Adresse, genau 10 Zeichen aus `0`, `1` und `F` |
| ON Code (2 Zeichen aus '0', '1' und 'F') | CodeOn | string | FF | EIN-Befehl, genau 2 Zeichen |
| OFF Code (2 Zeichen aus '0', '1' und 'F') | CodeOff | string | F0 | AUS-Befehl, genau 2 Zeichen |
| Sende-Zyklen | Repeat | integer | 2 | Wie oft die Telegramme gesendet werden (1–4). Der Stick wiederholt jedes Telegramm zusätzlich selbst. |

Klein geschriebenes `f` ist erlaubt. Ein Code mit falscher Länge oder anderen Zeichen setzt den Instanzstatus „Ungültiger Code“, Senden wird dann abgelehnt.

**Eigenschaften per Skript setzen:**

```php
IPS_SetProperty(12345, 'Code', '0F0F0F0F0F');
IPS_ApplyChanges(12345);
```

**Instanzstatus:**

| Status | Bedeutung |
| :----- | :-------- |
| 102 | Aktiv |
| 201 | Ungültiger Code: Adresse, EIN- oder AUS-Code hat die falsche Länge oder andere Zeichen als `0`, `1` und `F`. |

## 5. Statusvariablen

| Ident | Name | Typ | Beschreibung |
| :---- | :--- | :-- | :----------- |
| STATE | Status | boolean | Zuletzt gesendeter Schaltbefehl (`true` = EIN). Wechselt nach der Sendedauer des Sticks (ca. 0,7 Sekunden je Sende-Zyklus). |

Bei Instanzen, die vor Version 6.00 angelegt wurden, heißt die Statusvariable `STATE`. Den Namen kann der Nutzer selbst ändern.

## 6. Visualisierung

### Kachel Visualisierung

![Kachel Visualisierung](../imgs/tile_switch_instance.png)

![Kachel Visualisierung](../imgs/tile_switch_list.png)

Die Bilder zeigen beispielhaft einen selbstlernenden Schaltaktor als Kachel im Raster und maximiert als Liste. Alle Schaltmodule sehen gleich aus.

### WebFront Visualisierung

![WebFront Visualisierung](../imgs/webfront_switch.png)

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
