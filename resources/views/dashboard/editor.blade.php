@extends('layouts.app')
@section('content')
<div class="space-y-4">
        @if(auth()->user()->role !== \App\UserRole::TaskForce)
            @include('dashboard.planner-filters')
        @endif
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Production Workspace</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau tugas produksi, feedback revisi, dan deadline konten yang ditugaskan kepada Anda.</p>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3">
            <span class="rounded-lg bg-blue-50 p-2 text-blue-600"><x-icon name="publish-calendar" /></span>
            <div><p class="text-xs text-slate-500">{{ ['all' => 'Semua periode', 'monthly' => 'Bulanan', 'weekly' => 'Mingguan', 'yearly' => 'Tahunan', 'custom' => 'Custom'][$filters['period']] }} · tanggal draft</p><p class="text-sm font-semibold text-slate-900">{{ $dashboard['updatedDate'] }}</p></div>
        </div>
    </div>
    <section aria-label="Ringkasan angka tugas" class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
        <x-kpi-card label="Total Tugas Saya" :count="$dashboard['total']" note="Seluruh tugas yang ditugaskan kepada Anda" icon="my-tasks" :href="route('my-tasks.index')" />
        <x-kpi-card label="On Progress" :count="$dashboard['counts']['on-progress'] ?? 0" note="Sedang dalam produksi" icon="progress" :href="route('my-tasks.index', ['status' => 'on-progress'])" />
        <x-kpi-card label="For Review" :count="$dashboard['counts']['for-review'] ?? 0" note="Menunggu keputusan reviewer" icon="review" tone="bg-amber-50 text-amber-700" :href="route('my-tasks.index', ['status' => 'for-review'])" />
        <x-kpi-card label="Revision" :count="$dashboard['counts']['revision'] ?? 0" note="Feedback perlu ditindaklanjuti" icon="revision" tone="bg-orange-50 text-orange-700" :href="route('my-tasks.index', ['status' => 'revision'])" />
        <x-kpi-card label="Deadline Mendatang" :count="$dashboard['soon']->count()" note="Hari ini hingga 7 hari ke depan" icon="publish-calendar" :href="route('my-tasks.index', ['scope' => 'due-soon'])" />
        <x-kpi-card label="Overdue" :count="$dashboard['overdue']->count()" note="Deadline terlewati, belum selesai" icon="overdue" tone="bg-red-50 text-red-700" :href="route('my-tasks.index', ['scope' => 'overdue'])" />
    </section>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-section-panel title="Distribusi Status Tugas" icon="status" :count="$dashboard['statuses']->sum('count')">
            <p class="mt-1 text-xs text-slate-500">Menampilkan On Progress, For Review, Revision, Approved, dan Canceled. Status lain tidak termasuk distribusi ini. Klik status untuk membuka tugas yang sesuai.</p>
            <div class="mt-5 space-y-3">
                @forelse ($dashboard['statuses'] as $row)<x-status-bar-row :row="$row" />@empty<p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Tidak ada tugas pada status yang ditampilkan</p>@endforelse
            </div>
        </x-section-panel>
        <x-section-panel title="Tren Deadline Produksi" icon="deadline">
            <p class="mt-1 text-xs text-slate-500">Distribusi deadline konten yang perlu ditindaklanjuti.</p>
            <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500"><span class="flex items-center gap-2"><span class="size-2 rounded-full bg-red-300"></span>Deadline terlewati</span><span class="flex items-center gap-2"><span class="size-2 rounded-full bg-blue-300"></span>Mendatang</span></div>
            <div class="mt-5 space-y-3">
                @forelse ($dashboard['trend'] as $row)<x-status-bar-row :row="$row" />@empty<p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Tidak ada deadline yang perlu ditindaklanjuti</p>@endforelse
            </div>
        </x-section-panel>
    </div>
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-section-panel title="Deadline Produksi Mendatang" icon="publish-calendar" :href="route('my-tasks.index', ['scope' => 'deadlines'])">
            <div class="mt-5 space-y-3">
                <h3 class="text-xs font-bold text-red-700">Deadline terlewati · {{ $dashboard['overdue']->count() }}</h3>
                @foreach ($dashboard['overdue'] as $record)<x-task-record-item :record="$record" />@endforeach
                <h3 class="mt-5 text-xs font-bold text-blue-700">Tujuh hari mendatang · {{ $dashboard['soon']->count() }}</h3>
                @foreach ($dashboard['soon'] as $record)<x-task-record-item :record="$record" />@endforeach
                @if ($dashboard['overdue']->isEmpty() && $dashboard['soon']->isEmpty())<p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Tidak ada deadline yang perlu ditindaklanjuti</p>@endif
            </div>
        </x-section-panel>
        <x-section-panel title="Feedback Revisi" icon="feedback">
            <div class="mt-5 space-y-3">@forelse ($dashboard['revisions'] as $record)<x-task-record-item :record="$record" :feedback="true" />@empty<p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Tidak ada tugas berstatus Revision</p>@endforelse</div>
        </x-section-panel>
    </div>
    <x-section-panel title="Ringkasan Tugas Saya" icon="my-tasks" link-label="Lihat Semua Tugas →" :href="route('my-tasks.index')">
        <div class="mt-5 space-y-3">@forelse ($dashboard['summary'] as $record)<x-task-record-item :record="$record" />@empty<p class="rounded-lg border border-dashed border-gray-200 p-8 text-center text-sm text-slate-500">Tidak ada tugas yang ditugaskan kepada Anda</p>@endforelse</div>
    </x-section-panel>
</div>
@endsection
