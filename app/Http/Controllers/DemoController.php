<?php

namespace App\Http\Controllers;

use App\Actions\StartDemo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    /**
     * Open the visitor's workspace, and create it on the first visit. There is no login.
     */
    public function store(StartDemo $startDemo): RedirectResponse
    {
        if (Auth::guest()) {
            Auth::login($startDemo->handle(), remember: true);
        }

        return to_route('dashboard');
    }
}
