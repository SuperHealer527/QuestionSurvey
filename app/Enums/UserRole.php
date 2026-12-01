<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Viewer = 'viewer';

    public function canManage(): bool
    {
        return $this !== self::Viewer;
    }
}
