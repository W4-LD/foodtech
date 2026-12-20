<?php

namespace App\Enums;

enum RoleName: string
{
    case Customer = 'customer';
    case Chef = 'chef';
    case Driver = 'driver';
    case Admin = 'admin';

    public function label(): string
    {
        return __(match ($this) {
            self::Customer => 'Customer',
            self::Chef => 'Chef / Kitchen',
            self::Driver => 'Delivery driver',
            self::Admin => 'Administrator',
        });
    }

    /** Where each role lands after signing in. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Customer => 'account.dashboard',
            self::Chef => 'kitchen.board',
            self::Driver => 'driver.home',
            self::Admin => 'admin.dashboard',
        };
    }
}
