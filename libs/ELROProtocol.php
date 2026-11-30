<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          ELROProtocol.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */

/**
 * Protokoll des HE853 / AB600 USB-Sticks ohne Symcon-Abhängigkeit.
 *
 * Ein Befehl besteht aus fünf HID-Reports zu 8 Byte: 01 und 02 enthalten die Funk-Timings,
 * 03 und 04 die Daten, 05 startet das Senden. Die Timings stehen in 10-µs-Schritten
 * (Start-, End-, Datenbit 0/1 je High/Low), dazu Anzahl Datenbits und Anzahl Rahmen,
 * die der Stick selbst wiederholt.
 *
 * Protokoll „UK“ (Intertechno / ELRO mit DIP- bzw. Drehschaltern): Adresse und Befehl als Hex-Zeichen,
 * je Zeichen zwei Tri-State-Stellen des Intertechno-Codes ('0', '1', 'F').
 * Quelle Intertechno-Code: https://wiki.fhem.de/wiki/Intertechno_Code_Berechnung
 *
 * Protokoll „AnBan“ (selbstlernende ELRO / Home Easy Geräte, auch Dimmer): Gerätecode, Zähler und Befehl
 * werden über eine Ersetzungstabelle verschlüsselt (28 Bit).
 *
 * Telegrammaufbau aus Mitschnitten des USB-Sticks und der Hersteller-Software „USB Controler“ (2011,
 * Tabelle RFSpec in AnBanLight.mdb); gegengeprüft mit he853-cli (https://github.com/darth-hp/he853-cli,
 * nur Protokolldetails, kein Code übernommen).
 */
class ELROProtocol
{
    /** Timing-Reports „UK“: Start 320/9700 µs, Bit 0 320/960 µs, Bit 1 960/320 µs, 24 Bit, 18 Rahmen. */
    public const TimingUK = ['01002003CA000000', '0200206060201812'];

    /** Timing-Reports „AnBan“: Start 320/4800 µs, Bit 0 320/960 µs, Bit 1 960/320 µs, 28 Bit, 7 Rahmen. */
    public const TimingAnBan = ['01002001E0000000', '0200206060201C07'];

    /**
     * Ersetzungstabelle „AnBan“: High-Byte für die erste, Low-Byte für die zweite Stufe.
     */
    public const AnBanTable = [
        0x609, 0x306, 0x803, 0xA08, 0x00A, 0x200, 0xC02, 0x40C,
        0xE04, 0x70E, 0x507, 0x105, 0xF01, 0xB0F, 0xD0B, 0x90D
    ];

    /** Höchster Gerätecode „AnBan“ (16 Bit). */
    public const AnBanMaxDeviceCode = 0xFFFF;

    /** Anzahl der Dimmstufen „AnBan“. */
    public const AnBanDimLevels = 8;

    /** Zuordnung zwei Intertechno-Stellen → Hex-Zeichen des Sticks. */
    public const CodeMap = [
        '00' => '0',
        '0F' => '1',
        '01' => '3',
        'F0' => '4',
        '10' => 'C',
        'FF' => '5',
        'F1' => '7',
        '1F' => 'D',
        '11' => 'F'
    ];

    /** Länge der Adresse in Hex-Zeichen. */
    public const AddressLength = 5;

    /**
     * Wandelt einen Intertechno-Code in Hex-Zeichen um.
     *
     * @param string $Code Gerade Anzahl Zeichen aus '0', '1' und 'F' (Groß-/Kleinschreibung egal).
     *
     * @return string Hex-Zeichen oder Leerstring bei ungültigem Code.
     */
    public static function CodeToHex(string $Code): string
    {
        $Code = strtoupper(trim($Code));
        if (($Code === '') || (strlen($Code) % 2 !== 0)) {
            return '';
        }
        $Hex = '';
        foreach (str_split($Code, 2) as $Pair) {
            if (!isset(self::CodeMap[$Pair])) {
                return '';
            }
            $Hex .= self::CodeMap[$Pair];
        }
        return $Hex;
    }

    /**
     * Wandelt Hex-Zeichen in den Intertechno-Code um (Anzeige in der Zusammenfassung).
     * Unbekannte Zeichen werden übersprungen.
     *
     * @param string $Hex Hex-Zeichen der Adresse.
     *
     * @return string Intertechno-Code aus '0', '1' und 'F'.
     */
    public static function HexToCode(string $Hex): string
    {
        $Map = array_flip(self::CodeMap);
        $Code = '';
        foreach (str_split(strtoupper($Hex)) as $Char) {
            $Code .= $Map[$Char] ?? '';
        }
        return $Code;
    }

    /**
     * Berechnet die Adresse aus den DIP-Schaltern.
     *
     * Je zwei Schalter bilden ein Hex-Zeichen, beginnend mit Bit8/Bit9:
     * Schalter n (gerade) nicht gesetzt = +1, Schalter n+1 nicht gesetzt = +4.
     *
     * @param bool[] $Bits Zustand Bit0 … Bit9 (true = Stellung ON).
     *
     * @return string Adresse mit 5 Hex-Zeichen.
     */
    public static function DipToHex(array $Bits): string
    {
        $Target = '';
        for ($Index = 8; $Index >= 0; $Index -= 2) {
            $Value = 0;
            if (!($Bits[$Index] ?? false)) {
                $Value += 1;
            }
            if (!($Bits[$Index + 1] ?? false)) {
                $Value += 4;
            }
            $Target .= dechex($Value);
        }
        return $Target;
    }

    /**
     * Baut die Telegramme für einen Schaltbefehl.
     *
     * @param string $Address Adresse mit 5 Hex-Zeichen.
     * @param string $Command Befehl mit 1 Hex-Zeichen.
     *
     * @return string[] Binäre Telegramme in Sendereihenfolge, leer bei ungültigen Parametern.
     */
    public static function BuildTelegrams(string $Address, string $Command): array
    {
        if (!preg_match('/^[0-9A-Fa-f]{' . self::AddressLength . '}$/', $Address)
            || !preg_match('/^[0-9A-Fa-f]$/', $Command)) {
            return [];
        }
        return [
            hex2bin(self::TimingUK[0]),
            hex2bin(self::TimingUK[1]),
            hex2bin('03' . $Address . $Command . '00000000'),
            hex2bin('0400000000000000'),
            hex2bin('0500000000000000')
        ];
    }

    /**
     * Baut die Telegramme „AnBan“ für selbstlernende Geräte.
     *
     * Nibbles: 1, Zähler/EIN-Flag, Gerätecode (4 Nibbles, niederwertig zuerst), Dimmstufe.
     * Beide Stufen verketten die Nibbles per XOR mit dem vorherigen Ergebnis und ersetzen sie über AnBanTable.
     * Das Ergebnis (7 Nibbles = 28 Bit) wird um 2 Bit nach rechts rotiert und linksbündig in Report 03 gelegt.
     *
     * @param int  $DeviceCode Gerätecode 0 … 65535 (frei wählbar, das Gerät lernt ihn an).
     * @param int  $Counter    Umlaufender Zähler je Tastendruck (gesendet werden nur Bit 0 und 1).
     * @param bool $On         true = EIN, false = AUS.
     * @param int  $Level      Dimmstufe 1 … 8 (nur mit $On), 0 = ohne Dimmstufe.
     *
     * @return string[] Binäre Telegramme in Sendereihenfolge, leer bei ungültigen Parametern.
     */
    public static function BuildAnBanTelegrams(int $DeviceCode, int $Counter, bool $On, int $Level = 0): array
    {
        if (($DeviceCode < 0) || ($DeviceCode > self::AnBanMaxDeviceCode)
            || ($Level < 0) || ($Level > self::AnBanDimLevels) || (!$On && ($Level > 0))) {
            return [];
        }
        $Nibbles = [
            1,
            (($Counter << 2) & 0x0F) | ($On ? 2 : 0),
            $DeviceCode & 0x0F,
            ($DeviceCode >> 4) & 0x0F,
            ($DeviceCode >> 8) & 0x0F,
            ($DeviceCode >> 12) & 0x0F
        ];
        $Command = ($Level > 0) ? (($Level - 1) | 8) : 0;

        $Key = [];
        $Previous = 0;
        foreach ($Nibbles as $Index => $Nibble) {
            $Previous = (self::AnBanTable[$Nibble ^ $Previous] >> 8) & 0x0F;
            $Key[$Index] = $Previous;
        }
        $Code = [];
        $Previous = 0;
        foreach ($Key as $Index => $Nibble) {
            $Previous = self::AnBanTable[$Nibble ^ $Previous] & 0x0F;
            $Code[$Index] = $Previous;
        }
        $Code[6] = $Command ^ 9;

        $Value = 0;
        for ($Index = 6; $Index >= 0; $Index--) {
            $Value = ($Value << 4) | $Code[$Index];
        }
        $Value = ($Value >> 2) | (($Value & 0x03) << 26);
        $Data = sprintf('%02X%02X%02X%02X', ($Value >> 20) & 0xFF, ($Value >> 12) & 0xFF, ($Value >> 4) & 0xFF, ($Value << 4) & 0xFF);

        return [
            hex2bin(self::TimingAnBan[0]),
            hex2bin(self::TimingAnBan[1]),
            hex2bin('03' . $Data . '000000'),
            hex2bin('0400000000000000'),
            hex2bin('0500000000000000')
        ];
    }
}

/* @} */
