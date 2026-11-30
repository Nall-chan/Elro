<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */
require_once __DIR__ . '/../libs/ELROBase.php';  // ELROBase Klasse

/**
 * ELRODimmerAnBan ermöglicht das Schalten und Dimmen selbstlernender 433MHz Dimmer (ELRO / Home Easy, Protokoll „AnBan“).
 * Der Dimmer kennt 8 Helligkeitsstufen; die Statusvariable Helligkeit zeigt sie als Prozentwert (13, 25, 38, … 100 %).
 * Erweitert ELROAnBan.
 *
 * @property int $PendingIntensity Gesendete Helligkeit in Prozent, -1 = unverändert.
 */
class ELRODimmerAnBan extends ELROAnBan
{
    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterVariableInteger(ELROVariable::Intensity, $this->Translate('Intensity'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_SLIDER,
            'MIN'          => 0,
            'MAX'          => 100,
            'STEP_SIZE'    => 1,
            'SUFFIX'       => ' %',
            'USAGE_TYPE'   => 2,
            'ICON'         => 'lightbulb'
        ], 1);
        $this->EnableAction(ELROVariable::Intensity);
        $this->PendingIntensity = -1;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->PendingIntensity = -1;
        parent::ApplyChanges();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident == ELROVariable::Intensity) {
            $this->SendDim(self::PercentToLevel((int) $Value));
            return;
        }
        parent::RequestAction($Ident, $Value);
    }

    /**
     * Schaltet den Dimmer ein (mit der zuletzt im Gerät gespeicherten Helligkeit) oder aus.
     *
     * @param bool $State true = EIN, false = AUS.
     *
     * @return bool true, wenn das Telegramm an den Stick übergeben wurde.
     */
    public function SendSwitch(bool $State): bool
    {
        if (!parent::SendSwitch($State)) {
            return false;
        }
        $this->PendingIntensity = -1;
        return true;
    }

    /**
     * Dimmt auf eine der 8 Helligkeitsstufen.
     *
     * @param int $Level 1 … 8 (8 = hellste Stufe), 0 = AUS.
     *
     * @return bool true, wenn das Telegramm an den Stick übergeben wurde.
     */
    public function SendDim(int $Level): bool
    {
        if (($Level < 0) || ($Level > ELROProtocol::AnBanDimLevels)) {
            echo $this->Translate('Invalid dim level, allowed are 0 to 8!') . PHP_EOL;
            return false;
        }
        if ($Level === 0) {
            if (!parent::SendSwitch(false)) {
                return false;
            }
            $this->PendingIntensity = 0;
            return true;
        }
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent instance!') . PHP_EOL;
            return false;
        }
        if (!$this->Transmit($this->BuildAnBanTelegrams(true, $Level))) {
            return false;
        }
        $this->PendingState = true;
        $this->PendingIntensity = self::LevelToPercent($Level);
        $this->StartUpdateTimer();
        return true;
    }

    /**
     * Übernimmt Schaltzustand und Helligkeit nach Ablauf der Sendedauer.
     */
    protected function ApplyPendingState(): void
    {
        parent::ApplyPendingState();
        if ($this->PendingIntensity >= 0) {
            $this->SetValue(ELROVariable::Intensity, $this->PendingIntensity);
            $this->PendingIntensity = -1;
        }
    }

    /**
     * Prozent → Dimmstufe (aufgerundet, damit jeder Wert > 0 % mindestens Stufe 1 ergibt).
     */
    private static function PercentToLevel(int $Percent): int
    {
        $Percent = max(0, min(100, $Percent));
        return (int) ceil($Percent * ELROProtocol::AnBanDimLevels / 100);
    }

    /**
     * Dimmstufe → Prozent (gerundet).
     */
    private static function LevelToPercent(int $Level): int
    {
        return (int) round($Level * 100 / ELROProtocol::AnBanDimLevels);
    }
}

/* @} */
