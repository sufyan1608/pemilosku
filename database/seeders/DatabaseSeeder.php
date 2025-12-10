<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run()
    {
        // Tambahkan 2 variabel tetap
        Setting::updateOrCreate(
            ['attribute' => 'vote'],
            ['value' => 'off']
        );

        Setting::updateOrCreate(
            ['attribute' => 'periode'],
            ['value' => 'off']
        );

        // Hanya generate user & candidate jika lokal
        if (app()->isLocal()) {
            User::factory(10)->create();
            Candidate::factory(4)->create();
        }
    }
}
