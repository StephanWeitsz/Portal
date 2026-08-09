<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Packages\Properties\Database\seeders\PropertyDomainSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            InitialAdminUserSeeder::class,
            TestUserSeeder::class,
            PropertyDomainSeeder::class,
        ]);
    }
}
