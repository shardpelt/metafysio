<?php

namespace App\Enums\Records;

enum AuditAction: string
{
    case Opened = 'opened';
    case Made = 'made';
    case Changed = 'changed';
    case Removed = 'removed';
}
