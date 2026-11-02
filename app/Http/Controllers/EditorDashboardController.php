<?php

namespace App\Http\Controllers;

use App\EditorDashboardQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EditorDashboardController extends Controller
{
    public function index(Request $request, EditorDashboardQuery $dashboard): View
    {
        return view('dashboard.editor', [
            'title' => 'Dashboard',
            'page' => 'dashboard',
            'editorDashboard' => true,
            'dashboard' => $dashboard->get($request->user()),
        ]);
    }
}
