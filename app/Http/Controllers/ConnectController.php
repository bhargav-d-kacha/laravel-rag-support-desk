<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConnectController extends Controller
{
    /**
     * Show how an AI assistant connects to this workspace through MCP.
     */
    public function show(Request $request): Response
    {
        return Inertia::render('Connect', [
            'tokens' => $request->user()->tokens()->latest('id')->get(['id', 'name', 'created_at', 'last_used_at']),
            'mcpUrl' => url('/mcp'),
        ]);
    }

    public function storeToken(Request $request): RedirectResponse
    {
        Inertia::flash('token', $request->user()->createToken('MCP token', ['mcp'])->plainTextToken);

        return back();
    }

    public function destroyToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back();
    }
}
