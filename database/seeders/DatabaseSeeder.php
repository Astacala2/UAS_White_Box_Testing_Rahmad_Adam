<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data contoh RundownMaker.
     */
    public function run(): void
    {
        $this->call(RundownSeeder::class);
    }
}
