<?php

namespace App\Enums;

enum FileKind: string
{
    case Source = 'source';
    case Reviewed = 'reviewed';

    public function label(): string
    {
        return match ($this) {
            self::Source => 'File for review',
            self::Reviewed => 'Reviewed file',
        };
    }
}
