<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          ELROConstants.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */

/**
 * GUIDs für Datenfluss und Parent.
 */
class ELROGuid
{
    /** HID-Instanz mit dem HE853 / AB600 USB-Stick. */
    public const HidIO = '{E6D7692A-7F4C-441D-827B-64062CFE1C02}';
    /** Datenfluss zum HID (TX). */
    public const SendToHid = '{4A550680-80C5-4465-971E-BBF83205A02B}';
}

/**
 * Namen der Eigenschaften (Properties) aller ELRO-Module.
 */
class ELROProperty
{
    /** Anzahl der Sende-Zyklen. */
    public const Repeat = 'Repeat';
    /** Präfix der DIP-Schalter (Bit0 … Bit9). */
    public const DipBit = 'Bit';
    /** Drehschalter: Buchstabe bzw. römische Ziffer. */
    public const CharAdr = 'CharAdr';
    /** Drehschalter: Zahl. */
    public const ByteAdr = 'ByteAdr';
    /** Intertechno Generic: 10-stelliger Adresscode. */
    public const Code = 'Code';
    /** Intertechno Generic: 2-stelliger EIN-Code. */
    public const CodeOn = 'CodeOn';
    /** Intertechno Generic: 2-stelliger AUS-Code. */
    public const CodeOff = 'CodeOff';
    /** Selbstlernende Geräte (AnBan): Gerätecode 0 … 65535. */
    public const DeviceCode = 'DeviceCode';
    /** Selbstlernender Dimmer: kennt feste Dimmstufen (sonst nur Dimmzyklus, Variable Helligkeit entfällt). */
    public const HasDimLevels = 'HasDimLevels';
}

/**
 * Idents der Timer.
 */
class ELROTimer
{
    /** Setzt die Statusvariable, nachdem der Stick mutmaßlich fertig gesendet hat. */
    public const UpdateState = 'UpdateState';
}

/**
 * Idents der Statusvariablen.
 */
class ELROVariable
{
    /** Schaltzustand. */
    public const State = 'STATE';
    /** Helligkeit in Prozent (Dimmer). */
    public const Intensity = 'INTENSITY';
    /** Dimmzyklus läuft (Dimmer ohne feste Stufen, z. B. HE878). */
    public const DimCycle = 'DIM_CYCLE';
}

/* @} */
