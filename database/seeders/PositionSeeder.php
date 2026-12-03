<?php

namespace Database\Seeders;

use App\Models\Election;
use App\Models\Position;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    /**
     * Positions referenced by MockCandidatesSeeder (IDs 1-4).
     */
    private const POSITIONS = [
        1 => ['name' => 'Chairperson', 'description' => 'Leads the club and chairs meetings.'],
        2 => ['name' => 'Vice Chairperson', 'description' => 'Assists the chairperson and steps in when needed.'],
        3 => ['name' => 'Treasurer', 'description' => 'Manages the club finances.'],
        4 => ['name' => 'Secretary', 'description' => 'Keeps records and handles correspondence.'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::POSITIONS as $id => $attributes) {
            if (Position::find($id)) {
                continue;
            }

            $position = new Position();
            $position->id = $id;
            $position->name = $attributes['name'];
            $position->description = $attributes['description'];
            $position->save();
        }

        $election = Election::first();

        if ($election) {
            $election->positions()->sync(Position::pluck('id'));
        }
    }
}
