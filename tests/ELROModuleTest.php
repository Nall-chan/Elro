<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Instanz-Tests der ELRO-Module mit den Symcon-Stubs und dem HID aus den IOStubs.
 */
class ELROModuleTest extends TestCase
{
    private const HID = '{E6D7692A-7F4C-441D-827B-64062CFE1C02}';
    private const DIP = '{49575274-BD5B-4FE1-AF7B-D98F2566BFE0}';
    private const Gen = '{C336B7C1-0F32-4601-B5ED-376546FC1779}';
    private const RS = '{4334935A-A711-45F8-AE9D-FED61A118ABF}';
    private const RS2 = '{006FF555-940D-40DE-B9B5-CDBE22C0828D}';
    private const RS3 = '{7AC6EBE8-8AC9-43F8-930F-0813D10F52C2}';
    private const AnBanSwitch = '{119601F9-8F64-43C0-9414-5F29A9CDDF9A}';
    private const AnBanDimmer = '{1DC3DF3B-F89A-4DF6-B4EF-BED02201C556}';

    /** Sendedauer je Zyklus aus ELROAnBan::TransmitTimePerCycle. */
    private const AnBanTransmitTimePerCycle = 300;

    /** Sendedauer je Zyklus aus ELROBase::TransmitTimePerCycle. */
    private const TransmitTimePerCycle = 700;

    private int $HidID;

    public function setUp(): void
    {
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/stubs/IOStubs/library.json');
        parent::setUp();
        $this->HidID = IPS_CreateInstance(self::HID);
        IPS_ApplyChanges($this->HidID);
    }

    /**
     * Standardkonfiguration je Modul: Zusammenfassung, Telegramm EIN, Telegramm AUS.
     */
    public static function defaultModules(): array
    {
        return [
            'DIP'           => [self::DIP, 'IT FFFFFFFFFF', '555555', '555554'],
            'Generic'       => [self::Gen, 'IT 0000000000', '000005', '000004'],
            'RS (AB600)'    => [self::RS, 'IT 000000000F', '000015', '000014'],
            'RS2 (FLS 100)' => [self::RS2, 'IT 0FFF0FFF0F', '151511', '151510'],
            'RS3 (REV)'     => [self::RS3, 'IT 1FFF1FF0FF', 'D5D455', 'D5D450'],
        ];
    }

    public static function anBanModules(): array
    {
        return [
            'Schalter' => [self::AnBanSwitch],
            'Dimmer'   => [self::AnBanDimmer],
        ];
    }

    /**
     * Gerätecode 1, Zähler 1 (EIN) und 2 (AUS); Report 03 aus ELROProtocolTest::anBanVectors.
     */
    #[DataProvider('anBanModules')]
    public function testAnBanSwitch(string $ModuleID): void
    {
        $Iid = $this->createDevice($ModuleID);
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame('AnBan 1', IPS_GetObject($Iid)['ObjectSummary']);

        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->assertTrue($Intf->SendSwitch(true));
        $this->assertSame($this->anBanTelegrams('2501fde0', 2), $this->popTelegrams());
        $this->assertSame(2 * self::AnBanTransmitTimePerCycle, $this->timerInterval($Intf));
        $this->assertTrue($Intf->SendSwitch(false));
        $this->assertSame($this->anBanTelegrams('245513a0', 2), $this->popTelegrams());

        $Intf->RequestAction('UpdateState', true);
        $this->assertFalse(GetValue(IPS_GetObjectIDByIdent('STATE', $Iid)));
    }

    #[DataProvider('anBanModules')]
    public function testAnBanInvalidDeviceCode(string $ModuleID): void
    {
        $Iid = $this->createDevice($ModuleID, ['DeviceCode' => 65536]);
        $this->assertSame(IS_EBASE + 1, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame('', IPS_GetObject($Iid)['ObjectSummary']);

        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Invalid address configuration!') . PHP_EOL);
        $this->assertFalse($Intf->SendSwitch(true));
        $this->assertSame([], $this->popTelegrams());
    }

    public function testAnBanSwitchHasNoIntensity(): void
    {
        $Iid = $this->createDevice(self::AnBanSwitch);
        $this->assertFalse(@IPS_GetObjectIDByIdent('INTENSITY', $Iid));
    }

    public function testAnBanDimmer(): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $StateID = IPS_GetObjectIDByIdent('STATE', $Iid);
        $IntensityID = IPS_GetObjectIDByIdent('INTENSITY', $Iid);

        // Stufe 4 mit Zähler 1, danach Stufe 8 mit Zähler 2
        $this->assertTrue($Intf->SendDim(4));
        $this->assertSame($this->anBanTelegrams('0901fde0', 1), $this->popTelegrams());
        $this->assertSame(0, GetValue($IntensityID));
        $Intf->RequestAction('UpdateState', true);
        $this->assertTrue(GetValue($StateID));
        $this->assertSame(4, GetValue($IntensityID));

        $Intf->RequestAction('INTENSITY', 8);
        $this->assertSame($this->anBanTelegrams('19739b60', 1), $this->popTelegrams());
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame(8, GetValue($IntensityID));
    }

    public static function intensityLevels(): array
    {
        return [
            'Stufe 1' => [1],
            'Stufe 4' => [4],
            'Stufe 8' => [8],
        ];
    }

    /**
     * Die Variable Helligkeit enthält die Rohstufe; die Darstellung rechnet selbst in Prozent um.
     */
    #[DataProvider('intensityLevels')]
    public function testAnBanDimmerIntensityIsLevel(int $Level): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Intf->RequestAction('INTENSITY', $Level);
        $this->assertSame(bin2hex(ELROProtocol::BuildAnBanTelegrams(1, 1, true, $Level)[2]), $this->popTelegrams()[2]);
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame($Level, GetValue(IPS_GetObjectIDByIdent('INTENSITY', $Iid)));
    }

    public function testAnBanDimmerIntensityOutOfRange(): void
    {
        $Intf = IPS\InstanceManager::getInstanceInterface($this->createDevice(self::AnBanDimmer));
        $this->expectOutputString($Intf->Translate('Invalid dim level, allowed are 0 to 8!') . PHP_EOL);
        $Intf->RequestAction('INTENSITY', 50);
        $this->assertSame([], $this->popTelegrams());
    }

    public function testAnBanDimmerZeroSwitchesOff(): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Intf->RequestAction('INTENSITY', 0);
        $this->assertSame($this->anBanTelegrams('25b26060', 1), $this->popTelegrams());
        $Intf->RequestAction('UpdateState', true);
        $this->assertFalse(GetValue(IPS_GetObjectIDByIdent('STATE', $Iid)));
        $this->assertSame(0, GetValue(IPS_GetObjectIDByIdent('INTENSITY', $Iid)));
    }

    public function testAnBanDimmerSwitchKeepsIntensity(): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Intf->SendDim(4);
        $Intf->RequestAction('UpdateState', true);
        $Intf->SendDim(8);
        // Schalten nach dem Dimmen: der letzte Befehl gewinnt, die Helligkeit bleibt bei Stufe 4
        $Intf->SendSwitch(false);
        $Intf->RequestAction('UpdateState', true);
        $this->assertFalse(GetValue(IPS_GetObjectIDByIdent('STATE', $Iid)));
        $this->assertSame(4, GetValue(IPS_GetObjectIDByIdent('INTENSITY', $Iid)));
    }

    /**
     * Dimmzyklus (HE878, live geprüft): EIN bei eingeschaltetem Dimmer startet den Zyklus, ein weiteres EIN stoppt ihn.
     */
    public function testAnBanDimmerDimCycle(): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $CycleID = IPS_GetObjectIDByIdent('DIM_CYCLE', $Iid);

        // EIN bei ausgeschaltetem Dimmer startet keinen Zyklus
        $Intf->SendSwitch(true);
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame(0, GetValue($CycleID));
        $this->popTelegrams();

        // Starten: ein EIN-Telegramm mit dem nächsten Zähler
        $Intf->RequestAction('DIM_CYCLE', 1);
        $this->assertSame(bin2hex(ELROProtocol::BuildAnBanTelegrams(1, 2, true)[2]), $this->popTelegrams()[2]);
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame(1, GetValue($CycleID));

        // Gleicher Wunsch wie der Stand: nichts senden
        $Intf->RequestAction('DIM_CYCLE', 1);
        $this->assertSame([], $this->popTelegrams());

        // Stoppen per normalem EIN
        $this->assertTrue($Intf->SendSwitch(true));
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame(0, GetValue($CycleID));
        $this->assertTrue(GetValue(IPS_GetObjectIDByIdent('STATE', $Iid)));

        // Starten, dann AUS: Zyklus gilt als beendet
        $Intf->SendDimCycle();
        $Intf->SendSwitch(false);
        $Intf->RequestAction('UpdateState', true);
        $this->assertSame(0, GetValue($CycleID));
    }

    public function testAnBanDimmerDimCycleNeedsDimmerOn(): void
    {
        $Intf = IPS\InstanceManager::getInstanceInterface($this->createDevice(self::AnBanDimmer));
        $this->expectOutputString($Intf->Translate('Switch the dimmer on before dimming!') . PHP_EOL);
        $this->assertFalse($Intf->SendDimCycle());
        $this->assertSame([], $this->popTelegrams());
    }

    /**
     * Ohne feste Stufen (HE878): Variable Helligkeit entfällt, Stufen werden abgelehnt, 0 schaltet weiter aus.
     */
    public function testAnBanDimmerWithoutDimLevels(): void
    {
        $Iid = $this->createDevice(self::AnBanDimmer, ['Repeat' => 1]);
        $this->assertNotFalse(@IPS_GetObjectIDByIdent('INTENSITY', $Iid));

        IPS_SetProperty($Iid, 'HasDimLevels', false);
        IPS_ApplyChanges($Iid);
        $this->assertFalse(@IPS_GetObjectIDByIdent('INTENSITY', $Iid));
        $this->assertNotFalse(@IPS_GetObjectIDByIdent('DIM_CYCLE', $Iid));

        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->assertTrue($Intf->SendDim(0));
        $Intf->RequestAction('UpdateState', true);
        $this->assertFalse(GetValue(IPS_GetObjectIDByIdent('STATE', $Iid)));
        $this->popTelegrams();

        $this->expectOutputString($Intf->Translate('This dimmer has no fixed dim levels!') . PHP_EOL);
        $this->assertFalse($Intf->SendDim(4));
        $this->assertSame([], $this->popTelegrams());

        // Zurück auf „Ja“ legt die Variable wieder an
        IPS_SetProperty($Iid, 'HasDimLevels', true);
        IPS_ApplyChanges($Iid);
        $this->assertNotFalse(@IPS_GetObjectIDByIdent('INTENSITY', $Iid));
    }

    public function testAnBanDimmerInvalidLevel(): void
    {
        $Intf = IPS\InstanceManager::getInstanceInterface($this->createDevice(self::AnBanDimmer));
        $this->expectOutputString($Intf->Translate('Invalid dim level, allowed are 0 to 8!') . PHP_EOL);
        $this->assertFalse($Intf->SendDim(9));
        $this->assertSame([], $this->popTelegrams());
    }

    #[DataProvider('defaultModules')]
    public function testDefaultConfiguration(string $ModuleID, string $Summary, string $On, string $Off): void
    {
        $Iid = $this->createDevice($ModuleID);
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame($Summary, IPS_GetObject($Iid)['ObjectSummary']);
        $this->assertSame($this->HidID, IPS_GetInstance($Iid)['ConnectionID']);

        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->assertTrue($Intf->SendSwitch(true));
        $this->assertSame($this->expectedTelegrams($On, 2), $this->popTelegrams());
        $this->assertTrue($Intf->SendSwitch(false));
        $this->assertSame($this->expectedTelegrams($Off, 2), $this->popTelegrams());
    }

    public function testStateFollowsAfterTransmitTime(): void
    {
        $Iid = $this->createDevice(self::RS, ['Repeat' => 3]);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $StateID = IPS_GetObjectIDByIdent('STATE', $Iid);
        $this->assertFalse(GetValue($StateID));

        $this->assertTrue($Intf->SendSwitch(true));
        // Variable folgt erst über den Timer
        $this->assertFalse(GetValue($StateID));
        $this->assertSame(3 * self::TransmitTimePerCycle, $this->timerInterval($Intf));

        $Intf->RequestAction('UpdateState', true);
        $this->assertTrue(GetValue($StateID));
        $this->assertSame(0, $this->timerInterval($Intf));
    }

    public function testLastCommandWinsWhileTransmitting(): void
    {
        $Iid = $this->createDevice(self::RS);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $StateID = IPS_GetObjectIDByIdent('STATE', $Iid);

        $Intf->SendSwitch(true);
        $Intf->SendSwitch(false);
        $Intf->RequestAction('UpdateState', true);
        $this->assertFalse(GetValue($StateID));
    }

    public function testRequestActionWithInteger(): void
    {
        $Iid = $this->createDevice(self::Gen);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $Intf->RequestAction('STATE', 1);
        $this->assertSame($this->expectedTelegrams('000005', 2), $this->popTelegrams());
    }

    public function testDipSwitches(): void
    {
        // Live: Bit4, Bit5, Bit9 = ON → „IT 0FFF00FFFF“
        $Iid = $this->createDevice(self::DIP, ['Bit4' => true, 'Bit5' => true, 'Bit9' => true, 'Repeat' => 1]);
        $this->assertSame('IT 0FFF00FFFF', IPS_GetObject($Iid)['ObjectSummary']);
        IPS\InstanceManager::getInstanceInterface($Iid)->SendSwitch(true);
        $this->assertSame($this->expectedTelegrams('150555', 1), $this->popTelegrams());
    }

    public function testGenericLowercaseCode(): void
    {
        // Live: 0f0f0f0f0f → „IT 0F0F0F0F0F“, Telegramm 03 11 11 15 …
        $Iid = $this->createDevice(self::Gen, ['Code' => '0f0f0f0f0f', 'Repeat' => 1]);
        $this->assertSame(IS_ACTIVE, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame('IT 0F0F0F0F0F', IPS_GetObject($Iid)['ObjectSummary']);
        IPS\InstanceManager::getInstanceInterface($Iid)->SendSwitch(true);
        $this->assertSame($this->expectedTelegrams('111115', 1), $this->popTelegrams());
    }

    public static function invalidGenericCodes(): array
    {
        return [
            'Code zu kurz'      => [['Code' => '0F0F']],
            'Code ungültig'     => [['Code' => '0F0X0F0F0F']],
            'EIN-Code zu kurz'  => [['CodeOn' => 'F']],
            'AUS-Code ungültig' => [['CodeOff' => '2F']],
        ];
    }

    #[DataProvider('invalidGenericCodes')]
    public function testGenericInvalidCode(array $Configuration): void
    {
        $Iid = $this->createDevice(self::Gen, $Configuration);
        $this->assertSame(IS_EBASE + 1, IPS_GetInstance($Iid)['InstanceStatus']);
        $this->assertSame('', IPS_GetObject($Iid)['ObjectSummary']);

        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        $this->expectOutputString($Intf->Translate('Invalid address configuration!') . PHP_EOL);
        $this->assertFalse($Intf->SendSwitch(true));
        $this->assertSame([], $this->popTelegrams());
    }

    public function testNoActiveParent(): void
    {
        $Iid = $this->createDevice(self::RS);
        $Intf = IPS\InstanceManager::getInstanceInterface($Iid);
        (function ()
        {
            $this->SetStatus(IS_EBASE);
        })->call(IPS\InstanceManager::getInstanceInterface($this->HidID));

        $this->expectOutputString($Intf->Translate('Instance has no active parent instance!') . PHP_EOL);
        $this->assertFalse($Intf->SendSwitch(true));
        $this->assertSame([], $this->popTelegrams());
    }

    public function testInvalidIdent(): void
    {
        $Intf = IPS\InstanceManager::getInstanceInterface($this->createDevice(self::RS));
        $this->expectOutputString($Intf->Translate('Invalid Ident.') . PHP_EOL);
        $Intf->RequestAction('Unknown', true);
    }

    public function testReceiveDataFilterBlocksReports(): void
    {
        $this->createDevice(self::RS);
        // Der Stick meldet dauernd seinen Puffer; ohne ReceiveData würde jeder Report einen Fehler auslösen.
        IPS\InstanceManager::getInstanceInterface($this->HidID)->PushEvent(0, hex2bin('0500000000000000'));
        IPS\InstanceManager::getInstanceInterface($this->HidID)->PushEvent(0, hex2bin('01002003CA000000'));
        $this->expectNotToPerformAssertions();
    }

    /**
     * Legt eine Geräteinstanz an, übernimmt die Konfiguration und wendet sie an.
     */
    private function createDevice(string $ModuleID, array $Configuration = []): int
    {
        $Iid = IPS_CreateInstance($ModuleID);
        IPS_ConnectInstance($Iid, $this->HidID);
        if (count($Configuration) > 0) {
            IPS_SetConfiguration($Iid, json_encode($Configuration));
        }
        IPS_ApplyChanges($Iid);
        return $Iid;
    }

    /**
     * Erwartete Telegramme (hex) für Adresse + Befehl (6 Zeichen ohne führendes 03).
     */
    private function expectedTelegrams(string $AddressCommand, int $Repeat): array
    {
        $Cycle = [
            '01002003ca000000',
            '0200206060201812',
            '03' . strtolower($AddressCommand) . '00000000',
            '0400000000000000',
            '0500000000000000'
        ];
        return array_merge(...array_fill(0, $Repeat, $Cycle));
    }

    /**
     * Erwartete Telegramme „AnBan“ (hex) mit den 4 Datenbytes von Report 03.
     */
    private function anBanTelegrams(string $Data, int $Repeat): array
    {
        $Cycle = [
            '01002001e0000000',
            '0200206060201c07',
            '03' . $Data . '000000',
            '0400000000000000',
            '0500000000000000'
        ];
        return array_merge(...array_fill(0, $Repeat, $Cycle));
    }

    /**
     * Holt alle Telegramme aus dem HID-Stub (hex).
     */
    private function popTelegrams(): array
    {
        $Hid = IPS\InstanceManager::getInstanceInterface($this->HidID);
        $Telegrams = [];
        while ($Hid->HasEvent()) {
            $Event = $Hid->PopEvent();
            $this->assertSame(0, $Event['EventID']);
            $Telegrams[] = bin2hex($Event['Buffer']);
        }
        return $Telegrams;
    }

    private function timerInterval(object $Intf): int
    {
        return (function ()
        {
            return $this->GetTimerInterval('UpdateState');
        })->call($Intf);
    }
}
