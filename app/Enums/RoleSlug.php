<?php

namespace App\Enums;

enum RoleSlug: string
{
    case Superadmin = 'superadmin';
    case User = 'user';
    case Creator = 'creator';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Super Admin',
            self::User => 'User',
            self::Creator => 'Creator',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Superadmin => 'admin.dashboard',
            self::User => 'user.dashboard',
            self::Creator => 'creator.dashboard',
        };
    }
}
