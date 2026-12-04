<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Support\CurrentEntity;
use App\Support\EntitySettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentEntity $current): View
    {
        $portal = $current->portal();

        return view('client.dashboard', [
            'user' => $request->user(),
            'entity' => $portal,
            'settings' => new EntitySettings($portal),
        ]);
    }
}
