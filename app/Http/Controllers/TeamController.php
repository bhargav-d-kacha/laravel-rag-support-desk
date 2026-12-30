<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Team', [
            'team' => $user->team->only(['id', 'name', 'ai_credits']),
            'members' => $user->team->users()->orderBy('name')->get(['id', 'name', 'email']),
            'tokens' => $user->tokens()->latest('id')->get(['id', 'name', 'abilities', 'last_used_at']),
            'inviteUrl' => URL::temporarySignedRoute('team.join', now()->addDays(3), ['team' => $user->team_id]),
            'mcpUrl' => url('/mcp'),
            'apiUrl' => route('api.tickets.store'),
        ]);
    }

    /**
     * Remember a signed invitation until the visitor has registered.
     */
    public function join(Request $request, Team $team): RedirectResponse
    {
        $request->session()->put('invited_team_id', $team->id);

        return to_route('register');
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'ability' => ['required', Rule::in(['tickets', 'mcp'])],
        ]);

        Inertia::flash('token', $request->user()->createToken($data['name'], [$data['ability']])->plainTextToken);

        return back();
    }

    public function destroyToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back();
    }
}
