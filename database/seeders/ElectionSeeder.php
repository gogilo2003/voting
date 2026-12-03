<?php

namespace Database\Seeders;

use App\Models\Election;
use Illuminate\Database\Seeder;

class ElectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Election::first()) {
            return;
        }

        $election = new Election();
        $election->title = '2026 Club Elections';
        $election->description = 'Mock election used for local development.';
        $election->start_at = now()->subDay();
        $election->end_at = now()->addMonth();
        $election->save();
    }
}
