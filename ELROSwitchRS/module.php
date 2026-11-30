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
 * ELROSwitchRS ermöglicht das Steuern von 433MHz Intertechno-Geräten (AB600) mit Drehschaltern.
 * Erweitert ELRORotarySwitch.
 */
class ELROSwitchRS extends ELRORotarySwitch
{
    protected const CommandOn = '5';
    protected const CommandOff = '4';
    protected const DefaultCharAdr = '00';
    protected const DefaultByteAdr = '00';
    protected const AddressSuffix = '1';
}

/* @} */
