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
 * ELROSwitchRS2 ermöglicht das Steuern von 433MHz Geräten vom Typ FLS 100 mit Drehschaltern.
 * Erweitert ELRORotarySwitch.
 */
class ELROSwitchRS2 extends ELRORotarySwitch
{
    protected const CommandOn = '1';
    protected const CommandOff = '0';
    protected const DefaultCharAdr = '15';
    protected const DefaultByteAdr = '15';
    protected const AddressSuffix = '1';
}

/* @} */
