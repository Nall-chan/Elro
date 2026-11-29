<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */
require_once __DIR__ . '/../libs/ELROBase.php';  // ELROBase Klasse

/**
 * ELROSwitchGen ermöglicht das Steuern von 433Mhz Intertechno-Geräten.
 * Erweitert ELROBase.
 */
class ELROSwitchGen extends ELROBase
{
    protected string $on;
    protected string $off;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString('Code', '0000000000');
        $this->RegisterPropertyString('CodeOn', 'FF');
        $this->RegisterPropertyString('CodeOff', 'F0');
        $this->RegisterPropertyInteger('Repeat', 2);
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     */
    protected function GetAddress(): string
    {
        // Das Formular erlaubt auch ein kleines 'f', die Umrechnung kennt nur Großbuchstaben.
        $Address = strtoupper(trim($this->ReadPropertyString('Code')));
        $On = strtoupper(trim($this->ReadPropertyString('CodeOn')));
        $Off = strtoupper(trim($this->ReadPropertyString('CodeOff')));
        if (!preg_match('/^[01F]{10}$/', $Address)
            || !preg_match('/^[01F]{2}$/', $On)
            || !preg_match('/^[01F]{2}$/', $Off)) {
            return '';
        }
        $this->on = $this->ToHex($On);
        $this->off = $this->ToHex($Off);
        $Target = '';
        for ($index = 0; $index < strlen($Address); $index = $index + 2) {
            $Target .= $this->ToHex(substr($Address, $index, 2));
        }
        return $Target;
    }

    /**
     * Liefert den Hex-Code von einem Intertechno Code.
     *
     * @param string $Char Zwei Zeichen aus '0', '1' und 'F' (vorher geprüft).
     *
     * @return string Hex-Zeichen oder Leerstring bei unbekanntem Paar.
     */
    private function ToHex(string $Char): string
    {
        switch ($Char) {
            case '00':
                return '0';
            case '0F':
                return '1';
            case '01':
                return '3';
            case 'F0':
                return '4';
            case '10':
                return 'C';
            case 'FF':
                return '5';
            case 'F1':
                return '7';
            case '1F':
                return 'D';
            case '11':
                return 'F';
        }
        return '';
    }
}

/* @} */
