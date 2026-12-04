<?php

use App\Models\Candidate;
use App\Models\Election;
use App\Models\Position;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function ballotUser(string $phone = '0711000000', string $email = 'voter@example.com'): User
{
    return User::forceCreate([
        'name' => 'Ballot Voter',
        'email' => $email,
        'phone' => $phone,
        'email_verified_at' => now(),
        'first_login_completed' => true,
        'password' => Hash::make('password'),
    ]);
}

function ballotElection(string $title = 'Annual Election'): array
{
    $election = Election::forceCreate([
        'title' => $title,
        'description' => 'Test election',
        'start_at' => now()->subDay(),
        'end_at' => now()->addDay(),
    ]);

    $positions = collect(['Chairperson', 'Secretary'])->map(function (string $name, int $index) use ($election) {
        $position = Position::forceCreate([
            'name' => $name,
            'description' => $name.' position',
        ]);

        $election->positions()->attach($position->id);

        $candidates = collect(range(1, 2))->map(function (int $offset) use ($position, $election, $index) {
            $candidateUser = ballotUser(
                '0722'.str_pad((string) ($index * 2 + $offset), 6, '0', STR_PAD_LEFT),
                'candidate'.$index.$offset.'@example.com',
            );

            return Candidate::forceCreate([
                'user_id' => $candidateUser->id,
                'position_id' => $position->id,
                'election_id' => $election->id,
            ]);
        });

        return ['position' => $position, 'candidates' => $candidates];
    });

    return [$election, $positions];
}

test('dashboard reports an incomplete ballot without votes', function () {
    $voter = ballotUser();
    ballotElection();

    $this->actingAs($voter)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasVoted', false)
            ->where('voted', [])
        );
});

test('dashboard reports completion when every position has a vote', function () {
    $voter = ballotUser();
    [$election, $positions] = ballotElection();

    foreach ($positions as $entry) {
        Vote::forceCreate([
            'user_id' => $voter->id,
            'election_id' => $election->id,
            'position_id' => $entry['position']->id,
            'candidate_id' => $entry['candidates']->first()->id,
        ]);
    }

    $this->actingAs($voter)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('hasVoted', true)
            ->has('voted')
        );
});

test('votes are recorded for the authenticated user and active election', function () {
    $voter = ballotUser();
    $other = ballotUser('0711000001', 'other@example.com');
    [$election, $positions] = ballotElection();

    $payload = [
        'voter' => $other->id,
        'election' => $election->id + 999,
        'votes' => $positions->map(fn ($entry) => [
            'position' => $entry['position']->id,
            'candidate' => $entry['candidates']->first()->id,
        ])->all(),
    ];

    $this->actingAs($voter)
        ->post(route('dashboard-vote'), $payload)
        ->assertRedirect(route('dashboard'));

    foreach ($payload['votes'] as $vote) {
        $this->assertDatabaseHas('votes', [
            'user_id' => $voter->id,
            'election_id' => $election->id,
            'position_id' => $vote['position'],
            'candidate_id' => $vote['candidate'],
        ]);
    }

    $this->assertDatabaseMissing('votes', ['user_id' => $other->id]);
});

test('a candidate must belong to the submitted position', function () {
    $voter = ballotUser();
    [$election, $positions] = ballotElection();

    $first = $positions->first();
    $second = $positions->last();

    $this->actingAs($voter)
        ->post(route('dashboard-vote'), [
            'votes' => [[
                'position' => $first['position']->id,
                'candidate' => $second['candidates']->first()->id,
            ]],
        ])
        ->assertSessionHasErrors('votes.0.candidate');

    $this->assertDatabaseCount('votes', 0);
});
