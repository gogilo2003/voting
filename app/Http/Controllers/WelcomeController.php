<?php

namespace App\Http\Controllers;

use App\Models\Election;
use App\Support\ElectionTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class WelcomeController extends Controller
{
    use ElectionTrait;

    /**
     * Handle the incoming request.
     */
    public function index(Request $request)
    {
        $election = Election::where('start_at', '<', now())
            ->orderBy('created_at', 'DESC')
            ->first();

        if ($election) {
            $election->load(['positions' => fn ($query) => $query->orderBy('positions.id')]);
            $election->load(['positions.candidates' => function ($query) use ($election) {
                $query->where('election_id', $election->id)
                    ->with('user');
            }]);

            $election = $this->mapElection($election);
        }

        return Inertia::render('Result', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'election' => $election,
        ]);
    }

    public function results(Election $election)
    {
        $election->load(['positions' => fn ($query) => $query->orderBy('positions.id')]);
        $election->load(['positions.candidates' => function ($query) use ($election) {
            $query->where('election_id', $election->id)
                ->with('user');
        }]);

        return Inertia::render('Result', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'election' => $this->mapElection($election),
        ]);
    }
}
