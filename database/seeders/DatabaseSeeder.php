<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Las cuentas de prueba pertenecen a factories ejecutadas explícitamente
        // por el harness de tests, nunca al seeder desplegable por defecto.
    }
}
