<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case ProjectManager = 'project_manager';
    case Linguist = 'linguist';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::ProjectManager => 'Project manager',
            self::Linguist => 'Linguist',
        };
    }
}
