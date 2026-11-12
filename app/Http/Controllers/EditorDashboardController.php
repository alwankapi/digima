<?php

namespace App\Http\Controllers;

use App\DashboardFilters;
use App\EditorDashboardQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EditorDashboardController extends Controller
{
    public function index(Request $request, EditorDashboardQuery $dashboard): View
    {
        $filters = DashboardFilters::validate($request);

        return view('dashboard.editor', [
            'filters' => $filters,
            ...DashboardFilters::options($request->user()),
            'title' => 'Dashboard',
            'page' => 'dashboard',
            'editorDashboard' => true,
            'dashboard' => $dashboard->get($request->user(), $filters),
        ]);
    }
}
