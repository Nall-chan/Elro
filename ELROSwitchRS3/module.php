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
 * ELROSwitchRS3 ermöglicht das Steuern von 433MHz Geräten von REV mit Drehschaltern.
 * Erweitert ELRORotarySwitch.
 */
class ELROSwitchRS3 extends ELRORotarySwitch
{
    protected const CommandOn = '5';
    protected const CommandOff = '0';
    protected const DefaultCharAdr = 'D5';
    protected const DefaultByteAdr = 'D4';
    protected const AddressSuffix = '5';
}

/* @} */
