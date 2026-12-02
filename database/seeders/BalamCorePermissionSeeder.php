<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\WorkspacePermissions as P;
use Illuminate\Database\Seeder;

/**
 * Crea balamcore.view y lo asigna a roles de sistema que ya deberían tenerlo
 * (Administrador = todos; Operador = casi todos; Solo lectura = *.view).
 *
 * El front bloquea editar el rol Administrador ("Solo lectura"), así que
 * este permiso nuevo no se puede marcar a mano ahí: hay que sembrarlo.
 */
class BalamCorePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $name = P::BALAMCORE_VIEW;
        $meta = P::catalog()[$name];

        $permission = Permission::updateOrCreate(
            ['name' => $name],
            [
                'group' => $meta['group'],
                'description' => $meta['description'],
            ]
        );

        $roles = Role::query()
            ->where(function ($q) {
                $q->where('slug', 'admin')
                    ->orWhere('slug', 'operador')
                    ->orWhere('slug', 'solo_lectura')
                    ->orWhereIn('nombre', ['Administrador', 'Operador', 'Solo lectura', 'admin']);
            })
            ->get();

        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }
}
