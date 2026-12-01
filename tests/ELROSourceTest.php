<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';

use PHPUnit\Framework\TestCase;

/**
 * Prüfungen des Quelltextes, die weder die Stubs noch Symcon selbst abfangen.
 */
class ELROSourceTest extends TestCase
{
    private const Prefix = 'ELRO';

    private const Modules = ['ELROSwitchDIP', 'ELROSwitchGen', 'ELROSwitchRS', 'ELROSwitchRS2', 'ELROSwitchRS3', 'ELROSwitchAnBan', 'ELRODimmerAnBan'];

    /**
     * Kernel-Konstanten, die es in der Mindestversion (library.json, 9.0) gibt.
     * Neue Konstanten nur nach Prüfung der Mindestversion ergänzen: Eine fehlende Konstante ist ein Fatal Error,
     * die Stubs definieren aber alle Konstanten.
     */
    private const AllowedKernelConstants = ['IS_ACTIVE', 'IS_EBASE', 'VARIABLE_PRESENTATION_ENUMERATION', 'VARIABLE_PRESENTATION_SLIDER', 'VARIABLE_PRESENTATION_SWITCH'];

    /**
     * Symcon legt für jede öffentliche Methode die globale Funktion ELRO_<Methode> an.
     * Kollidiert sie mit einer PHP-Funktion, startet kein PHP mehr („failed to fill whole buffer“).
     */
    public function testInstanceFunctionsDoNotCollideWithPHP(): void
    {
        $Internal = get_defined_functions()['internal'];
        foreach (self::Modules as $Module) {
            require_once __DIR__ . '/../' . $Module . '/module.php';
            foreach ((new ReflectionClass($Module))->getMethods(ReflectionMethod::IS_PUBLIC) as $Method) {
                $Function = strtolower(self::Prefix . '_' . $Method->getName());
                $this->assertNotContains($Function, $Internal, $Module . '::' . $Method->getName());
            }
        }
    }

    public function testOnlyKernelConstantsOfMinimumVersion(): void
    {
        $UserConstants = array_keys(get_defined_constants(true)['user']);
        foreach ($this->sourceFiles() as $File) {
            $Tokens = token_get_all(file_get_contents($File));
            foreach ($Tokens as $Index => $Token) {
                if (!is_array($Token) || ($Token[0] !== T_STRING) || !in_array($Token[1], $UserConstants, true)) {
                    continue;
                }
                // Klassenkonstanten (Foo::Bar) überspringen
                $Previous = $Tokens[$Index - 1] ?? null;
                if (is_array($Previous) && ($Previous[0] === T_DOUBLE_COLON)) {
                    continue;
                }
                $this->assertContains($Token[1], self::AllowedKernelConstants, basename(dirname($File)) . '/' . basename($File) . ' Zeile ' . $Token[2]);
            }
        }
    }

    /**
     * Jeder Text in $this->Translate('…') und jede Beschriftung im Formular muss in jeder locale.json stehen.
     */
    public function testAllTextsAreTranslated(): void
    {
        $BaseTexts = $this->translateCalls(__DIR__ . '/../libs/ELROBase.php');
        foreach (self::Modules as $Module) {
            $Folder = __DIR__ . '/../' . $Module;
            $Locale = json_decode(file_get_contents($Folder . '/locale.json'), true)['translations']['de'];
            $Texts = array_merge(
                $BaseTexts,
                $this->translateCalls($Folder . '/module.php'),
                $this->formCaptions($Folder . '/form.json')
            );
            foreach (array_unique($Texts) as $Text) {
                $this->assertArrayHasKey($Text, $Locale, $Module);
            }
        }
    }

    /**
     * RegisterVariable… speichert den Namen unverändert. Er muss deshalb per $this->Translate('…') übergeben werden,
     * sonst heißen neue Variablen englisch (live festgestellt, Symcon 9.1).
     */
    public function testVariableNamesUseTranslate(): void
    {
        foreach ($this->sourceFiles() as $File) {
            preg_match_all('/RegisterVariable\\w+\\([^,]+,\\s*([^,]+),/', file_get_contents($File), $Matches);
            foreach ($Matches[1] as $Name) {
                $this->assertMatchesRegularExpression("/^\\\$this->Translate\\('/", trim($Name), basename(dirname($File)) . '/' . basename($File));
            }
        }
    }

    /**
     * @return string[]
     */
    private function sourceFiles(): array
    {
        $Files = glob(__DIR__ . '/../libs/*.php');
        foreach (self::Modules as $Module) {
            $Files[] = __DIR__ . '/../' . $Module . '/module.php';
        }
        return $Files;
    }

    /**
     * @return string[]
     */
    private function translateCalls(string $File): array
    {
        preg_match_all("/Translate\\('((?:[^'\\\\]|\\\\.)*)'\\)/", file_get_contents($File), $Matches);
        return $Matches[1];
    }

    /**
     * Beschriftungen (caption) im Formular, ohne reine Zahlen und Buchstaben der Schalter.
     *
     * @return string[]
     */
    private function formCaptions(string $File): array
    {
        $Captions = [];
        $Form = json_decode(file_get_contents($File), true);
        array_walk_recursive($Form, function ($Value, $Key) use (&$Captions)
        {
            if (($Key === 'caption') && !preg_match('/^([0-9]+|[A-Z]|[IVX]+)$/', $Value)) {
                $Captions[] = $Value;
            }
        });
        return $Captions;
    }
}
