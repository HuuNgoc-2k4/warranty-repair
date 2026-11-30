<?php

namespace App\Enums;

enum PartType: string
{
    case DISPLAY = 'DISPLAY';
    case POWER = 'POWER';
    case BOARD = 'BOARD';
    case STORAGE = 'STORAGE';
    case CAMERA = 'CAMERA';
    case ACCESSORY = 'ACCESSORY';
}
