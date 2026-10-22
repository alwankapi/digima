@extends('layouts.app')
@section('description', $page === 'dashboard' ? auth()->user()->role->description() : 'Workspace ' . $title . ' sesuai
    akses akun Anda.')
@section('content')
    @if ($page === 'dashboard')
        <div id="sidebarOverlay" class="sidebar-overlay">
        </div>
        <aside id="dashboardSidebar" class="dashboard-sidebar"><a href="{{ route(auth()->user()->role->value . '.dashboard') }}"
                class="flex items-center gap-3 px-3 py-2 mb-6">
                <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-600"><svg class="w-5 h-5 text-white"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg></div>
            </a>
            <nav class="flex-1 space-y-1">
                @foreach ($user->role->menu() as $key => $label)
                    <a href="#"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm {{ $page === $key ? 'bg-blue-50 text-blue-600' : 'text-gray-600' }}"><svg
                            class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" /></a>
                @endforeach
            </nav>
            <div class="pt-4 border-t border-gray-200">
                <div class="avatar">{{ $user->initials() }}</div>
            </div>
        </aside>
        <div class="dashboard-main">
            <header class="dashboard-header">
                <div class="header-left"><button id="sidebarToggleBtn" class="toggle-btn" aria-label="Toggle sidebar"><svg
                            class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg></button>
                    <div>
                        <div class="text-sm font-semibold text-gray-900">Dashboard</div>
                        <div class="text-xs text-gray-500">{{ $user->role->label() }}</div>
                    </div>
                </div>
                <div class="date-chip">{{ now()->locale('id')->translatedFormat('d F Y') }}</div>
            </header>
            <main class="dashboard-content">
                <h1 class="page-title">Dashboard Content Planner</h1>
                <p class="page-subtitle">Ringkasan konten dan progress mingguan</p>
                @if ($dashboardData)
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['total'] }}</div>
                            <div class="stat-label">Total Konten</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['on_progress'] }}</div>
                            <div class="stat-label">On Progress</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['for_review'] }}</div>
                            <div class="stat-label">Review</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['revision'] }}</div>
                            <div class="stat-label">Revision</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['soon'] }}</div>
                            <div class="stat-label">Deadline Dekat</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value">{{ $dashboardData['counts']['overdue'] }}</div>
                            <div class="stat-label">Overdue</div>
                        </div>
                    </div>
                    <div class="mt-8">
                        <h2 class="text-lg font-bold mb-4">Konten Terbaru</h2>
                        <div class="bg-white border rounded-lg">
                            <table class="table-styled">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Kampus</th>
                                        <th>Pillar</th>
                                        <th>Status</th>
                                        <th>Deadline</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($dashboardData['recent'] as $content)
                                        <tr>
                                            <td><a href="{{ route('content-planning.show', $content->id) }}"
                                                    class="text-blue-600">{{ Str::limit($content->title, 35) }}</a></td>
                                            <td><x-campus-label :campus="$content->campus" size="sm" /></td>
                                            <td>{{ $content->pillar->name ?? '—' }}</td>
                                            <td><span class="badge-status">{{ $content->status->label() }}</span></td>
                                            <td>{{ $content->production_deadline?->format('d M Y') ?? '—' }}</td>
                                    </tr>@empty<tr>
                                            <td colspan="5" class="text-center py-8">Belum ada konten</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
                @if ($recentActivities)
                    <div style="margin-top: 2rem;">
                        <x-activity-feed :activities="$recentActivities" />
                    </div>
                @endif
            </main>
        </div>
    @elseif($page === 'activity-history')
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Aktivitas Login / Logout</h2>
                    <p class="mt-1 text-sm text-slate-500">Riwayat akses pengguna, role, dan status login/logout.</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">{{ $activities->total() }} aktivitas</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Pengguna</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Kampus</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Waktu</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Aktivitas</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-slate-700 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($activities as $activity)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-700" aria-hidden="true">{{ collect(explode(' ', trim($activity->user_name ?? '')))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?' }}</span>
                                        <span class="text-sm font-semibold text-slate-900">{{ $activity->user_name ?: 'Pengguna tidak tersedia' }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4"><x-role-badge :role="\App\UserRole::tryFrom($activity->role ?? '')" /></td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ implode(', ', $activity->campuses ?? []) ?: '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">{{ $activity->logged_in_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs font-semibold {{ $activity->event === 'logout' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                        {{ $activity->event === 'logout' ? 'Logout' : 'Login' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $activity->successful ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $activity->successful ? 'Berhasil' : 'Gagal' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <h2 class="text-lg font-semibold text-slate-900">Belum ada aktivitas login.</h2>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                <span class="text-sm text-slate-600">Menampilkan {{ $activities->firstItem() ?? 0 }}–{{ $activities->lastItem() ?? 0 }} dari {{ $activities->total() }}</span>
                <div class="flex gap-2">
                    @if ($activities->previousPageUrl())
                        <a href="{{ $activities->previousPageUrl() }}" class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Sebelumnya</a>
                    @endif
                    @if ($activities->nextPageUrl())
                        <a href="{{ $activities->nextPageUrl() }}" class="px-4 py-2 border border-gray-300 rounded-lg text-slate-700 font-semibold hover:bg-gray-50 transition-colors">Berikutnya</a>
                    @endif
                </div>
            </div>
        </section>
    @else
        <section class="panel">
            <div class="empty">
                <div class="empty-icon"><x-icon :name="$page" /></div>
                <h2>{{ $title }} belum tersedia</h2>
                <p>Fitur ini belum diaktifkan. Anda dapat kembali ke Dashboard atau memperbarui profil.</p><a
                    href="{{ route(auth()->user()->role->value . '.dashboard') }}" class="btn btn-primary" style="margin-top:20px">Kembali ke
                    Dashboard</a>
            </div>
        </section>
    @endif
@endsection
