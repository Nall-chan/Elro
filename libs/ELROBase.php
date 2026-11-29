<?php

declare(strict_types=1);
/*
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

/**
 * ELROBase ist die Basis-Klasse für 433Mhz Funksteckdose, welche über den HE583 gesteuert wird.
 * Erweitert ipsmodule.
 */
abstract class ELROBase extends IPSModuleStrict
{
    /** Instanzstatus: Adresse bzw. Code ungültig. */
    protected const StatusInvalidAddress = IS_EBASE + 1;

    protected string $on;
    protected string $off;
    protected string $Address;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        parent::Create();
        $this->RegisterVariableBoolean('STATE', 'STATE', [
            'USE_ICON_FALSE' => false,
            'GLOW_COLOR'     => 16771899,
            'GLOW_INTENSITY' => 50,
            'ICON_FALSE'     => 'power-off',
            'USAGE_TYPE'     => 0,
            'ICON_TRUE'      => 'power-off',
            'PRESENTATION'   => VARIABLE_PRESENTATION_SWITCH
        ]);
        $this->EnableAction('STATE');
        $this->ConnectParent('{E6D7692A-7F4C-441D-827B-64062CFE1C02}');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
        $this->SetReceiveDataFilter('.9999999999.');
        $Address = $this->GetAddress();
        if ($Address === '') {
            // Ungültige Konfiguration: Senden wird in SendSwitch verweigert.
            $this->SetSummary('');
            $this->SetStatus(self::StatusInvalidAddress);
            return;
        }
        $this->SetStatus(IS_ACTIVE);
        $bin = '';
        for ($index = 0; $index < strlen($Address); $index++) {
            switch ($Address[$index]) {
                case '0':
                    $bin .= '00';
                    break;
                case '1':
                    $bin .= '0F';
                    break;
                case '3':
                    $bin .= '01';
                    break;
                case '4':
                    $bin .= 'F0';
                    break;
                case 'C':
                    $bin .= '10';
                    break;
                case '5':
                    $bin .= 'FF';
                    break;
                case '7':
                    $bin .= 'F1';
                    break;
                case 'D':
                    $bin .= '1F';
                    break;
                case 'F':
                    $bin .= '11';
                    break;
            }
        }
        $this->SetSummary('IT ' . $bin);
    }

    //################# ActionHandler

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident == 'STATE') {
            $this->SendSwitch((bool) $Value);
            return;
        }
        echo $this->Translate('Invalid Ident.') . PHP_EOL;
    }

    //################# PUBLIC

    /**
     * Schaltet den Aktor ein oder aus und führt die Statusvariable nach.
     */
    public function SendSwitch(bool $State): bool
    {
        if (!$this->HasActiveParent()) {
            echo $this->Translate('Instance has no active parent instance!') . PHP_EOL;
            return false;
        }
        $this->Address = $this->GetAddress();
        if ($this->Address === '') {
            echo $this->Translate('Invalid address configuration!') . PHP_EOL;
            return false;
        }
        $SendState = $State ? $this->on : $this->off;
        if (!$this->DoSend($SendState)) {
            echo $this->Translate('Error on transmit!') . PHP_EOL;
            return false;
        }
        $this->SetValue('STATE', $State);
        return true;
    }

    //################# PRIVATE

    /**
     * Sendet das Telegramm an den HE853.
     */
    protected function DoSend(string $Value): bool
    {
        $i = 0;
        $Repeat = $this->ReadPropertyInteger('Repeat');
        $SendData[] = hex2bin('01002003CA000000');
        $SendData[] = hex2bin('0200206060201812');
        $SendData[] = hex2bin('03' . $this->Address . $Value . '00000000');
        $SendData[] = hex2bin('0400000000000000');
        $SendData[] = hex2bin('0500000000000000');
        do {
            foreach ($SendData as $Data) {
                try {
                    $this->SendDebug('Send', $Data, 1);
                    $this->SendDataToParent(json_encode([
                        'DataID'  => '{4A550680-80C5-4465-971E-BBF83205A02B}',
                        'EventID' => 0,
                        'Buffer'  => bin2hex($Data)]));
                } catch (Exception $ex) {
                    return false;
                }
            }
            $i++;
        } while ($i < $Repeat);
        return true;
    }

    /**
     * Liefert die Adresse des Aktor im Hex-Format.
     *
     * @abstract
     *
     * @return string Adresse oder Leerstring bei ungültiger Konfiguration.
     */
    abstract protected function GetAddress(): string;
}

/* @} */
