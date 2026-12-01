<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Support\WorkspacePermissions as P;
use Illuminate\Database\Seeder;

class BalamCorePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $name = P::BALAMCORE_VIEW;

        $meta = P::catalog()[$name];

        Permission::updateOrCreate(
            ['name' => $name],
            [
                'group' => $meta['group'],
                'description' => $meta['description'],
            ]
        );
    }
}
