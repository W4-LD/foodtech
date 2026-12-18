<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public const PERMISSIONS = [
        'orders.view_all' => ['View all orders', ['admin', 'chef']],
        'orders.update_status' => ['Change order status', ['admin', 'chef']],
        'orders.assign_driver' => ['Assign drivers', ['admin']],
        'catalog.manage' => ['Manage meals and ingredients', ['admin']],
        'stock.manage' => ['Manage stock', ['admin', 'chef']],
        'packages.manage' => ['Manage subscription packages', ['admin']],
        'customers.manage' => ['Manage customers', ['admin']],
        'drivers.manage' => ['Manage drivers', ['admin']],
        'reports.view' => ['View reports', ['admin']],
        'deliveries.operate' => ['Operate own deliveries', ['driver']],
        'subscriptions.own' => ['Buy and manage own subscriptions', ['customer']],
    ];

    public function run(): void
    {
        foreach (RoleName::cases() as $r) {
            Role::query()->updateOrCreate(['name' => $r->value], ['label' => $r->label()]);
        }
        foreach (self::PERMISSIONS as $name => [$label, $roles]) {
            $p = Permission::query()->updateOrCreate(['name' => $name], ['label' => $label]);
            $p->roles()->sync(Role::query()->whereIn('name', $roles)->pluck('id'));
        }
    }
}
