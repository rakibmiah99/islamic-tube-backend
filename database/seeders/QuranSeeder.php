<?php

namespace Database\Seeders;

use App\Utils\QuranImporter;
use Illuminate\Database\Seeder;

class QuranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        (new QuranImporter)->importAll();
    }
}
