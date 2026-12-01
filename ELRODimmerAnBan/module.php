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
 * Zwei Dimmverfahren, je nach Gerät:
 * - Feste Stufen: 8 Helligkeitsstufen, die Statusvariable Helligkeit enthält die Stufe 0 … 8
 *   (die Darstellung rechnet sie für die Visualisierung selbst in Prozent um).
 * - Dimmzyklus (z. B. HE878, live geprüft): EIN bei eingeschaltetem Dimmer startet einen Zyklus
 *   (dunkler, heller, dunkler …), ein weiteres EIN stoppt ihn. Die Statusvariable Dimmen zeigt, ob er läuft.
 * Erweitert ELROAnBan.
 *
 * @property int $PendingIntensity Gesendete Dimmstufe 0 … 8, -1 = unverändert.
 * @property int $PendingDimCycle  Erwarteter Dimmzyklus (DimCycleStart/DimCycleStop), -1 = unverändert.
 */
class ELRODimmerAnBan extends ELROAnBan
{
    /** Wert der Statusvariable Dimmen: Zyklus gestoppt. */
    private const DimCycleStop = 0;
    /** Wert der Statusvariable Dimmen: Zyklus gestartet. */
    private const DimCycleStart = 1;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyBoolean(ELROProperty::HasDimLevels, true);
        $this->RegisterVariableInteger(ELROVariable::DimCycle, $this->Translate('Dimming'), [
            'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
            'ICON'         => 'lightbulb',
            'OPTIONS'      => json_encode([
                ['Value' => self::DimCycleStop, 'Caption' => $this->Translate('Stop'), 'IconValue' => '', 'IconActive' => false, 'Color' => -1],
                ['Value' => self::DimCycleStart, 'Caption' => $this->Translate('Start'), 'IconValue' => '', 'IconActive' => false, 'Color' => -1]
            ])
        ], 2);
        $this->EnableAction(ELROVariable::DimCycle);
        $this->PendingIntensity = -1;
        $this->PendingDimCycle = -1;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->PendingIntensity = -1;
        $this->PendingDimCycle = -1;
        parent::ApplyChanges();
        if ($this->ReadPropertyBoolean(ELROProperty::HasDimLevels)) {
            $this->RegisterVariableInteger(ELROVariable::Intensity, $this->Translate('Intensity'), [
                'PRESENTATION' => VARIABLE_PRESENTATION_SLIDER,
                'MIN'          => 0,
                'MAX'          => ELROProtocol::AnBanDimLevels,
                'STEP_SIZE'    => 1,
                'PERCENTAGE'   => true,
                'SUFFIX'       => ' %',
                'USAGE_TYPE'   => 2,
                'ICON'         => 'lightbulb'
            ], 1);
            $this->EnableAction(ELROVariable::Intensity);
        } else {
            // Vom Nutzer gewählt: Dimmer ohne feste Stufen, Hinweis auf das Löschen steht im Formular.
            $this->UnregisterVariable(ELROVariable::Intensity);
        }
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case ELROVariable::Intensity:
                $this->SendDim((int) $Value);
                return;
            case ELROVariable::DimCycle:
                // Jedes Telegramm schaltet den Zyklus um, daher nur senden, wenn sich der Wunsch vom Stand unterscheidet.
                if (((int) $Value === self::DimCycleStart) !== $this->IsDimCycleRunning()) {
                    $this->SendDimCycle();
                }
                return;
        }
        parent::RequestAction($Ident, $Value);
    }

    /**
     * Schaltet den Dimmer ein (mit der zuletzt im Gerät gespeicherten Helligkeit) oder aus.
     * Bei Dimmern mit Dimmzyklus startet bzw. stoppt EIN bei eingeschaltetem Dimmer den Zyklus.
     *
     * @param bool $State true = EIN, false = AUS.
     *
     * @return bool true, wenn das Telegramm an den Stick übergeben wurde.
     */
    public function SendSwitch(bool $State): bool
    {
        $WasOn = $this->IsSwitchedOn();
        $CycleRunning = $this->IsDimCycleRunning();
        if (!parent::SendSwitch($State)) {
            return false;
        }
        $this->PendingIntensity = -1;
        $this->PendingDimCycle = ($State && $WasOn && !$CycleRunning) ? self::DimCycleStart : self::DimCycleStop;
        return true;
    }

    /**
     * Startet oder stoppt den Dimmzyklus (Dimmer ohne feste Stufen, z. B. HE878).
     * Gesendet wird ein EIN-Telegramm; der Dimmer muss dafür eingeschaltet sein.
     *
     * @return bool true, wenn das Telegramm an den Stick übergeben wurde.
     */
    public function SendDimCycle(): bool
    {
        if (!$this->IsSwitchedOn()) {
            echo $this->Translate('Switch the dimmer on before dimming!') . PHP_EOL;
            return false;
        }
        return $this->SendSwitch(true);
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
        // Ohne feste Stufen schaltet ein Stufenbefehl nur auf volle Helligkeit (HE878, live geprüft).
        if (($Level > 0) && !$this->ReadPropertyBoolean(ELROProperty::HasDimLevels)) {
            echo $this->Translate('This dimmer has no fixed dim levels!') . PHP_EOL;
            return false;
        }
        if ($Level === 0) {
            if (!parent::SendSwitch(false)) {
                return false;
            }
            $this->PendingIntensity = 0;
            $this->PendingDimCycle = self::DimCycleStop;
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
        $this->PendingIntensity = $Level;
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
            if ($this->ReadPropertyBoolean(ELROProperty::HasDimLevels)) {
                $this->SetValue(ELROVariable::Intensity, $this->PendingIntensity);
            }
            $this->PendingIntensity = -1;
        }
        if ($this->PendingDimCycle >= 0) {
            $this->SetValue(ELROVariable::DimCycle, $this->PendingDimCycle);
            $this->PendingDimCycle = -1;
        }
    }

    /**
     * Schaltzustand inklusive eines noch nicht übernommenen, gerade gesendeten Befehls.
     */
    private function IsSwitchedOn(): bool
    {
        if ($this->GetTimerInterval(ELROTimer::UpdateState) > 0) {
            return $this->PendingState;
        }
        return $this->GetValue(ELROVariable::State);
    }

    /**
     * Dimmzyklus läuft, inklusive eines noch nicht übernommenen, gerade gesendeten Befehls.
     */
    private function IsDimCycleRunning(): bool
    {
        if (($this->GetTimerInterval(ELROTimer::UpdateState) > 0) && ($this->PendingDimCycle >= 0)) {
            return $this->PendingDimCycle === self::DimCycleStart;
        }
        return $this->GetValue(ELROVariable::DimCycle) === self::DimCycleStart;
    }
}

/* @} */
