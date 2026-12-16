<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case SKIPPED = 'SKIPPED';
    case FAILED = 'FAILED';
}
