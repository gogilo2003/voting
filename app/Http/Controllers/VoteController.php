<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoteRequest;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoteController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreVoteRequest $request)
    {
        $user = $request->user();

        $election = Election::where('start_at', '<', now())
            ->where('end_at', '>', now())
            ->with(['positions' => fn ($query) => $query->orderBy('positions.id')])
            ->orderBy('created_at', 'DESC')
            ->first();

        if (! $election) {
            throw ValidationException::withMessages([
                'election' => 'There is no active election.',
            ]);
        }

        $positionIds = $election->positions->pluck('id')->values();
        $submitted = collect($request->validated('votes'));

        if ($submitted->isEmpty()) {
            throw ValidationException::withMessages([
                'votes' => 'Select at least one candidate before submitting your ballot.',
            ]);
        }

        $invalidPositions = $submitted->pluck('position')->diff($positionIds);
        if ($invalidPositions->isNotEmpty()) {
            throw ValidationException::withMessages([
                'votes' => 'One or more selected positions are not part of the active election.',
            ]);
        }

        $existingPositionIds = Vote::where('user_id', $user->id)
            ->where('election_id', $election->id)
            ->whereIn('position_id', $positionIds)
            ->pluck('position_id');

        $alreadyVoted = $submitted->pluck('position')->intersect($existingPositionIds);
        if ($alreadyVoted->isNotEmpty()) {
            throw ValidationException::withMessages([
                'votes' => 'You have already voted for one or more of the selected positions.',
            ]);
        }

        $candidates = Candidate::where('election_id', $election->id)
            ->whereIn('id', $submitted->pluck('candidate'))
            ->get()
            ->keyBy('id');

        foreach ($submitted as $index => $vote) {
            $candidate = $candidates->get((int) $vote['candidate']);

            if (! $candidate || (int) $candidate->position_id !== (int) $vote['position']) {
                throw ValidationException::withMessages([
                    "votes.$index.candidate" => 'The selected candidate is not valid for that position.',
                ]);
            }
        }

        DB::transaction(function () use ($submitted, $user, $election) {
            foreach ($submitted as $vote) {
                Vote::create([
                    'user_id' => $user->id,
                    'election_id' => $election->id,
                    'position_id' => (int) $vote['position'],
                    'candidate_id' => (int) $vote['candidate'],
                ]);
            }
        });

        return redirect()->route('dashboard');
    }
}
