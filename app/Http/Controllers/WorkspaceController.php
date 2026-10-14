<?php

namespace App\Http\Controllers;

use App\Models\LoginActivity;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function __invoke(Request $request, string $role, string $page = 'dashboard'): View
    {
        $menu = $request->user()->role->menu();
        abort_unless(array_key_exists($page, $menu), 403);
        $activities = null;
        if ($page === 'activity-history') {
            abort_unless($request->user()->role === UserRole::SuperAdmin, 403);
            $activities = LoginActivity::query()->latest('logged_in_at')->latest('id')->paginate(15);
        }

        return view('workspace', ['user' => $request->user(), 'title' => $menu[$page], 'page' => $page, 'activities' => $activities]);
    }
}
