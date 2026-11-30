<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */
require_once __DIR__ . '/../libs/ELROBase.php';  // ELROBase Klasse

/**
 * ELROSwitchDIP ermöglicht das Steuern von 433MHz Geräten mit DIP-Schaltern.
 * Erweitert ELROBase.
 */
class ELROSwitchDIP extends ELROBase
{
    protected const CommandOn = '5';
    protected const CommandOff = '4';

    /** Anzahl der DIP-Schalter (Bit0 … Bit9). */
    private const DipCount = 10;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        for ($Index = 0; $Index < self::DipCount; $Index++) {
            $this->RegisterPropertyBoolean(ELROProperty::DipBit . $Index, false);
        }
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     */
    protected function GetAddress(): string
    {
        $Bits = [];
        for ($Index = 0; $Index < self::DipCount; $Index++) {
            $Bits[$Index] = $this->ReadPropertyBoolean(ELROProperty::DipBit . $Index);
        }
        return ELROProtocol::DipToHex($Bits);
    }
}

/* @} */
