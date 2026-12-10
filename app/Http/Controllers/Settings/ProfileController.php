<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the profile, read-only: the demo account is shared, so it can't
     * be changed or deleted.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/profile');
    }
}
