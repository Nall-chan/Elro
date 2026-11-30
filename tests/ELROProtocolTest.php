<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/ELROProtocol.php';

use PHPUnit\Framework\TestCase;

/**
 * Tests der Protokollklasse ohne Symcon-Abhängigkeit.
 *
 * Referenzen:
 * - Intertechno Haus-/Gerätecodes: https://wiki.fhem.de/wiki/Intertechno_Code_Berechnung
 * - Live-Mitschnitte vom 2026-11-29 (HE853, Debug der Instanzen bzw. des HID).
 */
class ELROProtocolTest extends TestCase
{
    /** Intertechno Hauscodes A–P bzw. Gerätecodes 1–16 (FHEM-Wiki), Tri-State je Stelle. */
    private const IntertechnoCodes = [
        '0000', 'F000', '0F00', 'FF00', '00F0', 'F0F0', '0FF0', 'FFF0',
        '000F', 'F00F', '0F0F', 'FF0F', '00FF', 'F0FF', '0FFF', 'FFFF'
    ];

    public function testCodeToHexLiveVectors(): void
    {
        // Live: Intertechno Generic mit Code 0F0F0F0F0F sendete 03 11 11 15 …
        $this->assertSame('11111', ELROProtocol::CodeToHex('0F0F0F0F0F'));
        $this->assertSame('11111', ELROProtocol::CodeToHex('0f0f0f0f0f'));
        $this->assertSame('00000', ELROProtocol::CodeToHex('0000000000'));
        // Standard EIN/AUS von Intertechno (FHEM-Wiki: FF = ein, F0 = aus)
        $this->assertSame('5', ELROProtocol::CodeToHex('FF'));
        $this->assertSame('4', ELROProtocol::CodeToHex('F0'));
    }

    public function testCodeToHexInvalid(): void
    {
        $this->assertSame('', ELROProtocol::CodeToHex(''));
        $this->assertSame('', ELROProtocol::CodeToHex('0F0'));
        $this->assertSame('', ELROProtocol::CodeToHex('0F0X0F0F0F'));
        $this->assertSame('', ELROProtocol::CodeToHex('2F'));
    }

    public function testCodeRoundTripAllCodes(): void
    {
        $Chars = ['0', '1', 'F'];
        for ($n = 0; $n < 3 ** 10; $n++) {
            $Code = '';
            $x = $n;
            for ($i = 0; $i < 10; $i++) {
                $Code .= $Chars[$x % 3];
                $x = intdiv($x, 3);
            }
            $Hex = ELROProtocol::CodeToHex($Code);
            $this->assertSame(5, strlen($Hex), $Code);
            $this->assertSame($Code, ELROProtocol::HexToCode($Hex), $Code);
        }
    }

    /**
     * Zusammenfassungen der Live-Instanzen (2026-11-29) zu ihrer Konfiguration.
     */
    public function testHexToCodeLiveSummaries(): void
    {
        $this->assertSame('000000000F', ELROProtocol::HexToCode('00001')); // AB600, A/1
        $this->assertSame('00000F000F', ELROProtocol::HexToCode('00101')); // Intertechno RS, A/3
        $this->assertSame('0FFF0FFF0F', ELROProtocol::HexToCode('15151')); // FLS 100, I/1
        $this->assertSame('1FFF1FF0FF', ELROProtocol::HexToCode('D5D45')); // REV, A/1
    }

    public function testDipToHex(): void
    {
        $Bits = array_fill(0, 10, false);
        $this->assertSame('55555', ELROProtocol::DipToHex($Bits));
        $this->assertSame('00000', ELROProtocol::DipToHex(array_fill(0, 10, true)));
        // Live: ELRO Schalter (DIP) mit Bit4, Bit5, Bit9 = ON, Zusammenfassung „IT 0FFF00FFFF“
        $Bits[4] = $Bits[5] = $Bits[9] = true;
        $this->assertSame('15055', ELROProtocol::DipToHex($Bits));
        $this->assertSame('0FFF00FFFF', ELROProtocol::HexToCode('15055'));
    }

    public function testBuildTelegrams(): void
    {
        $Telegrams = array_map('bin2hex', ELROProtocol::BuildTelegrams('11111', '5'));
        $this->assertSame([
            '01002003ca000000',
            '0200206060201812',
            '0311111500000000',
            '0400000000000000',
            '0500000000000000'
        ], $Telegrams);
        $this->assertSame('03d5d45000000000', bin2hex(ELROProtocol::BuildTelegrams('D5D45', '0')[2]));
    }

    public function testBuildTelegramsInvalid(): void
    {
        $this->assertSame([], ELROProtocol::BuildTelegrams('1111', '5'));
        $this->assertSame([], ELROProtocol::BuildTelegrams('111111', '5'));
        $this->assertSame([], ELROProtocol::BuildTelegrams('11111', ''));
        $this->assertSame([], ELROProtocol::BuildTelegrams('1111G', '5'));
    }

    /**
     * Die Auswahlwerte von „Intertechno Schalter (RS)“ müssen den Haus- und Gerätecodes des FHEM-Wikis entsprechen.
     */
    public function testRotarySwitchOptionsMatchIntertechnoCodes(): void
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/../ELROSwitchRS/form.json'), true);
        $Options = [];
        foreach ($Form['elements'] as $Element) {
            if (isset($Element['name']) && isset($Element['options'])) {
                $Options[$Element['name']] = array_column($Element['options'], 'value');
            }
        }
        $Expected = array_map([ELROProtocol::class, 'CodeToHex'], self::IntertechnoCodes);
        $this->assertSame($Expected, $Options['CharAdr']);
        $this->assertSame($Expected, $Options['ByteAdr']);
    }
}
