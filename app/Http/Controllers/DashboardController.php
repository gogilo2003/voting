<?php

namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\Vote;
use App\Support\ElectionTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class DashboardController extends Controller
{
    use ElectionTrait;

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $election = Election::where('start_at', '<', now())
            ->where('end_at', '>', now())
            ->with(['positions' => fn ($query) => $query->orderBy('positions.id')])
            ->orderBy('created_at', 'DESC')
            ->first();

        $hasVoted = false;
        $voted = [];

        if ($election) {
            $election->load(['positions.candidates' => function ($query) use ($election) {
                $query->where('election_id', $election->id)
                    ->with('user');
            }]);

            $positionIds = $election->positions->pluck('id');

            $votes = Vote::with(['candidate.user', 'position'])
                ->where('user_id', $user->id)
                ->where('election_id', $election->id)
                ->whereIn('position_id', $positionIds)
                ->get();

            $voted = $votes->mapWithKeys(function ($vote) {
                return [$vote->position_id => [
                    'position_id' => $vote->position_id,
                    'position_name' => $vote->position?->name,
                    'candidate_id' => $vote->candidate_id,
                    'candidate_name' => $vote->candidate?->user?->name,
                    'candidate_photo' => $vote->candidate?->user?->profile_photo_url,
                ]];
            })->all();

            $hasVoted = $positionIds->isNotEmpty()
                && $positionIds->diff($votes->pluck('position_id'))->isEmpty();

            $election = $this->mapElection($election);
        }

        $elections = $election ? null : Election::orderBy('created_at', 'DESC')
            ->where('end_at', '<', now())
            ->get();

        return Inertia::render('Dashboard', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'election' => $election,
            'elections' => $elections,
            'hasVoted' => $hasVoted,
            'voted' => (object) $voted,
        ]);
    }
}
