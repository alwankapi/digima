<div id="sidebarOverlay" class="sidebar-overlay"></div>
<aside id="dashboardSidebar" class="dashboard-sidebar">
  <div class="mb-6">
    <a href="{{ route(auth()->user()->role->value . '.dashboard') }}" class="flex items-center gap-3 px-3 py-2">
      <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-600">
        <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
        </svg>
      </div>
    </a>
  </div>

  <nav class="flex-1 space-y-1">
    @foreach($user->role->menu() as $key => $label)
      @php
        $destination = match ($key) {
          'dashboard' => route(auth()->user()->role->value . '.dashboard'),
          'publication' => route('admin-social-media.index'),
          'finished-content' => route('task-force.index'),
          'my-tasks' => route('my-tasks.index'),
          'review' => route('content-planning.review'),
          'users' => route('users.index'),
          'master-data' => route('master-data.index'),
          'content-planning' => route('content-planning.index'),
          'publish-calendar' => route('publish-calendar.index'),
          default => route('workspace', ['role' => $user->role->value, 'page' => $key]),
        };
        $active = $page === $key;
      @endphp
      <a href="{{ $destination }}" title="{{ $label }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $active ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"/>
      </a>
    @endforeach
  </nav>

  <div class="pt-4 border-t border-gray-200">
    <div class="flex items-center gap-2 px-2 py-2">
      <div class="avatar">{{ $user->initials() }}</div>
    </div>
  </div>
</aside>

<div class="dashboard-main">
  <header class="dashboard-header">
    <div class="header-left">
      <button id="sidebarToggleBtn" class="toggle-btn" aria-label="Toggle sidebar" aria-expanded="false">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
      </button>
      <div class="min-w-0">
        <div class="text-sm font-semibold text-gray-900">Dashboard</div>
        <div class="text-xs text-gray-500">{{ $user->role->label() }}</div>
      </div>
    </div>
    <div class="header-right">
      <div class="date-chip">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        {{ now()->locale('id')->translatedFormat('d F Y') }}
      </div>
    </div>
  </header>

  <main class="dashboard-content">
    <div class="page-header-pilot">
      <h1 class="page-title">Dashboard Content Planner</h1>
      <p class="page-subtitle">Ringkasan konten dan progress mingguan Anda</p>
    </div>

    @if($dashboardData)
      <div class="stats-grid">
