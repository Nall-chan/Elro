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
 * Der Stick erwartet Adresse und Befehl als Hex-Zeichen, je Zeichen zwei Tri-State-Stellen
 * des Intertechno-Codes ('0', '1', 'F'). Quelle Intertechno-Code: https://wiki.fhem.de/wiki/Intertechno_Code_Berechnung
 * Telegrammaufbau aus Mitschnitten des USB-Sticks.
 */
class ELROProtocol
{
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
            hex2bin('01002003CA000000'),
            hex2bin('0200206060201812'),
            hex2bin('03' . $Address . $Command . '00000000'),
            hex2bin('0400000000000000'),
            hex2bin('0500000000000000')
        ];
    }
}

/* @} */
