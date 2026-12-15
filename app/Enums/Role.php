<?php

namespace App\Enums;

/**
 * The roles the admin hands out; each is a flag on the users table.
 */
enum Role: string
{
    case Teacher = 'teacher';
    case Showcase = 'showcase';
    case Admin = 'admin';

    /**
     * Get the users column that holds the role.
     */
    public function column(): string
    {
        return match ($this) {
            self::Teacher => 'is_teacher',
            self::Showcase => 'is_showcase',
            self::Admin => 'is_admin',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Teacher => 'Öğretmen',
            self::Showcase => 'Demo hesap',
            self::Admin => 'Admin',
        };
    }
}
