<?php

namespace App\Enums;

enum LinkMode: string
{
    case Shared = 'shared';
    case Personal = 'personal';

    public function label(): string
    {
        return match ($this) {
            self::Shared => '共用端末',
            self::Personal => '個人端末',
        };
    }
}
