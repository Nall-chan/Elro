<?php

declare(strict_types=1);
/**
 * @addtogroup Elro
 * @{
 *
 * @file          ELROBase.php
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2020 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       5.21
 */
eval('declare(strict_types=1);namespace ELRO {?>' . file_get_contents(__DIR__ . '/helper/BufferHelper.php') . '}');
require_once __DIR__ . '/ELROConstants.php';  // Konstanten
require_once __DIR__ . '/ELROProtocol.php';  // Protokoll des USB-Sticks

/**
 * ELROBase ist die Basis-Klasse für 433MHz Funksteckdosen, welche über den HE853 / AB600 gesteuert werden.
 * Erweitert IPSModuleStrict.
 *
 * @property bool $PendingState Gesendeter Zustand, der nach Ablauf des Timers in die Statusvariable übernommen wird.
 */
abstract class ELROBase extends IPSModuleStrict
{
    use \ELRO\BufferHelper;

    /** Instanzstatus: Adresse bzw. Code ungültig. */
    protected const StatusInvalidAddress = IS_EBASE + 1;

    /**
     * Sendedauer des Sticks je Sende-Zyklus in Millisekunden.
     * Annahme: am 2026-11-29 gemessen (Stick nach dem Senden still: Repeat 1 < 1 s, 2 ≈ 1 s, 3 ≈ 2 s),
     * nicht vom Hersteller dokumentiert.
     */
    protected const TransmitTimePerCycle = 700;

    /** Befehl (1 Hex-Zeichen) für EIN. */
    protected const CommandOn = '';
    /** Befehl (1 Hex-Zeichen) für AUS. */
    protected const CommandOff = '';

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyInteger(ELROProperty::Repeat, 2);
        $this->RegisterVariableBoolean(ELROVariable::State, 'State', [
            'USE_ICON_FALSE' => false,
            'GLOW_COLOR'     => 16771899,
            'GLOW_INTENSITY' => 50,
            'ICON_FALSE'     => 'power-off',
            'USAGE_TYPE'     => 0,
            'ICON_TRUE'      => 'power-off',
            'PRESENTATION'   => VARIABLE_PRESENTATION_SWITCH
        ]);
        $this->EnableAction(ELROVariable::State);
        $this->RegisterTimer(ELROTimer::UpdateState, 0, 'IPS_RequestAction($_IPS["TARGET"], "' . ELROTimer::UpdateState . '", true);');
        $this->PendingState = false;
    }

    /**
     * Interne Funktion des SDK.
     * Schlägt beim Anlegen die HID-Instanz mit dem USB-Stick als Parent vor
     * (ersetzt ConnectParent, das es in IPSModuleStrict nicht gibt).
     */
    public function GetCompatibleParents(): string
    {
        return json_encode(['type' => 'connect', 'moduleIDs' => [ELROGuid::HidIO]]);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->SetTimerInterval(ELROTimer::UpdateState, 0);
        $this->PendingState = false;
        // Der Stick liefert keine Rückmeldung, daher keine Daten empfangen.
        // Eine leere DataID kommt nie vor, der Filter blockiert also alle Daten.
        $this->SetReceiveDataFilter('.*"DataID":"".*');
        $Address = $this->GetAddress();
        if ($Address === '') {
            // Ungültige Konfiguration: Senden wird in SendSwitch verweigert.
            $this->SetSummary('');
            $this->SetStatus(self::StatusInvalidAddress);
            return;
        }
        $this->SetStatus(IS_ACTIVE);
        $this->SetSummary('IT ' . ELROProtocol::HexToCode($Address));
    }

    //################# ActionHandler

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case ELROVariable::State:
                $this->SendSwitch((bool) $Value);
                return;
            case ELROTimer::UpdateState:
                $this->SetTimerInterval(ELROTimer::UpdateState, 0);
                $this->SetValue(ELROVariable::State, $this->PendingState);
                return;
        }
        echo $this->Translate('Invalid Ident.') . PHP_EOL;
    }

    //################# PUBLIC

    /**
     * Schaltet den Aktor ein oder aus.
     * Die Statusvariable folgt erst, wenn der Stick mutmaßlich fertig gesendet hat
     * (Repeat × TransmitTimePerCycle). Ein weiterer Befehl in dieser Zeit startet die Wartezeit neu.
     *
     * @param bool $State true = EIN, false = AUS.
     *
     * @return bool true, wenn das Telegramm an den Stick übergeben wurde.
     */
    public function SendSwitch(bool $State): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent instance!') . PHP_EOL;
            return false;
        }
        $Telegrams = ELROProtocol::BuildTelegrams($this->GetAddress(), $this->GetCommand($State));
        if (count($Telegrams) === 0) {
            echo $this->Translate('Invalid address configuration!') . PHP_EOL;
            return false;
        }
        if (!$this->DoSend($Telegrams)) {
            echo $this->Translate('Error on transmit!') . PHP_EOL;
            return false;
        }
        $this->PendingState = $State;
        $this->SetTimerInterval(
            ELROTimer::UpdateState,
            $this->ReadPropertyInteger(ELROProperty::Repeat) * self::TransmitTimePerCycle
        );
        return true;
    }

    //################# PRIVATE

    /**
     * Liefert den Befehl für den gewünschten Schaltzustand.
     *
     * @param bool $State true = EIN, false = AUS.
     *
     * @return string Befehl (1 Hex-Zeichen) oder Leerstring bei ungültiger Konfiguration.
     */
    protected function GetCommand(bool $State): string
    {
        return $State ? static::CommandOn : static::CommandOff;
    }

    /**
     * Sendet die Telegramme so oft wie konfiguriert an den HE853.
     *
     * @param string[] $Telegrams Binäre Telegramme aus ELROProtocol::BuildTelegrams.
     */
    protected function DoSend(array $Telegrams): bool
    {
        $Repeat = $this->ReadPropertyInteger(ELROProperty::Repeat);
        for ($i = 0; $i < $Repeat; $i++) {
            foreach ($Telegrams as $Data) {
                try {
                    $this->SendDebug('Send', $Data, 1);
                    $this->SendDataToParent(json_encode([
                        'DataID'  => ELROGuid::SendToHid,
                        'EventID' => 0,
                        'Buffer'  => bin2hex($Data)]));
                } catch (Exception $ex) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     *
     * @abstract
     *
     * @return string Adresse (5 Hex-Zeichen) oder Leerstring bei ungültiger Konfiguration.
     */
    abstract protected function GetAddress(): string;
}

/**
 * ELRORotarySwitch ist die Basis-Klasse für Aktoren mit zwei Drehschaltern (Buchstabe/Zahl).
 * Die Werte der Auswahlfelder im form.json sind bereits die Hex-Zeichen der Adresse.
 * Erweitert ELROBase.
 */
abstract class ELRORotarySwitch extends ELROBase
{
    /** Standardwert Drehschalter Buchstabe. */
    protected const DefaultCharAdr = '00';
    /** Standardwert Drehschalter Zahl. */
    protected const DefaultByteAdr = '00';
    /** Feste letzte Stelle der Adresse. */
    protected const AddressSuffix = '1';

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterPropertyString(ELROProperty::CharAdr, static::DefaultCharAdr);
        $this->RegisterPropertyString(ELROProperty::ByteAdr, static::DefaultByteAdr);
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     */
    protected function GetAddress(): string
    {
        $Address = $this->ReadPropertyString(ELROProperty::CharAdr)
            . $this->ReadPropertyString(ELROProperty::ByteAdr)
            . static::AddressSuffix;
        return preg_match('/^[0-9A-F]{' . ELROProtocol::AddressLength . '}$/', $Address) ? $Address : '';
    }
}

/* @} */
