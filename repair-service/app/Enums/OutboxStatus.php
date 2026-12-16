<?php

namespace App\Enums;

enum OutboxStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case DEAD = 'DEAD';
}
