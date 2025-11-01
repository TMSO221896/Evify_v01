<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            ['nombre' => 'anfitrion', 'descripcion' => 'Anfitrión - organiza eventos'],
            ['nombre' => 'proveedor', 'descripcion' => 'Proveedor - ofrece servicios'],
            ['nombre' => 'administrador', 'descripcion' => 'Administrador del sistema'],
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['nombre' => $r['nombre']], ['descripcion' => $r['descripcion']]);
        }
    }
}
