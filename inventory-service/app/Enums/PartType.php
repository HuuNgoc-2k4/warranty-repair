<?php

namespace App\Enums;

enum PartType: string
{
    case LAPTOP = 'LAPTOP';
    case WINDOWS = 'WINDOWS';
    case DESKTOP = 'DESKTOP';
    case AGENT_COMPUTER = 'AGENT_COMPUTER';
    case GAMING_GEAR = 'GAMING_GEAR';
    case DISPLAY = 'DISPLAY';
    case POWER = 'POWER';
    case BOARD = 'BOARD';
    case STORAGE = 'STORAGE';
    case CAMERA = 'CAMERA';
    case CPU = 'CPU';
    case GPU = 'GPU';
    case RAM = 'RAM';
    case PSU = 'PSU';
    case COOLING = 'COOLING';
    case CHASSIS = 'CHASSIS';
    case NETWORK = 'NETWORK';
    case AUDIO = 'AUDIO';
    case INPUT = 'INPUT';
    case CABLE = 'CABLE';
    case IO = 'IO';
    case EXPANSION = 'EXPANSION';
    case OPTICAL = 'OPTICAL';
    case MOUNTING = 'MOUNTING';
    case THERMAL = 'THERMAL';
    case ACCESSORY = 'ACCESSORY';
}
