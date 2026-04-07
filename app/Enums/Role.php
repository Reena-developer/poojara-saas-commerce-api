<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN    = 'admin';
    case MERCHANT = 'merchant';
    case CUSTOMER = 'customer';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function publicRoles(): array
    {
        return [
            self::CUSTOMER->value,
            self::MERCHANT->value,
        ];
    }
}