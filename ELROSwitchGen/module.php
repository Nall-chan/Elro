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
 * ELROSwitchGen ermöglicht das Steuern von 433MHz Intertechno-Geräten über den bekannten Code.
 * Erweitert ELROBase.
 */
class ELROSwitchGen extends ELROBase
{
    /** Länge des Adresscodes in Intertechno-Stellen. */
    private const CodeLength = 10;
    /** Länge der EIN-/AUS-Codes in Intertechno-Stellen. */
    private const CommandLength = 2;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(ELROProperty::Code, '0000000000');
        $this->RegisterPropertyString(ELROProperty::CodeOn, 'FF');
        $this->RegisterPropertyString(ELROProperty::CodeOff, 'F0');
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     * Ungültig ist auch ein ungültiger EIN- oder AUS-Code, damit der Instanzstatus ihn anzeigt.
     */
    protected function GetAddress(): string
    {
        if (($this->GetCommand(true) === '') || ($this->GetCommand(false) === '')) {
            return '';
        }
        return $this->ReadCode(ELROProperty::Code, self::CodeLength);
    }

    /**
     * Liefert den Befehl aus dem konfigurierten EIN- bzw. AUS-Code.
     */
    protected function GetCommand(bool $State): string
    {
        return $this->ReadCode($State ? ELROProperty::CodeOn : ELROProperty::CodeOff, self::CommandLength);
    }

    /**
     * Liest einen Intertechno-Code aus einer Eigenschaft und wandelt ihn in Hex-Zeichen um.
     *
     * @param string $Property Name der Eigenschaft.
     * @param int    $Length   Erwartete Anzahl Intertechno-Stellen.
     *
     * @return string Hex-Zeichen oder Leerstring bei ungültigem Code.
     */
    private function ReadCode(string $Property, int $Length): string
    {
        $Code = trim($this->ReadPropertyString($Property));
        if (strlen($Code) !== $Length) {
            return '';
        }
        return ELROProtocol::CodeToHex($Code);
    }
}

/* @} */
