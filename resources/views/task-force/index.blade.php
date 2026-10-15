@extends('layouts.app')
@section('description', 'Daftar konten jadi yang Anda kirimkan untuk publikasi.')
@section('content')
    <div class="page-actions"><a class="btn btn-primary" href="{{ route('task-force.create') }}">+ Kirim Konten Jadi</a></div>
    <section class="summary-grid master-summary">
        <a class="summary-card {{ request('status') ? '' : 'active' }}" href="{{ route('task-force.index') }}">
            <span>Total Konten</span><strong>{{ $counts->sum() }}</strong>
        </a>
        @foreach ([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
            <a class="summary-card {{ request('status') === $status->value ? 'active' : '' }}"
                href="{{ route('task-force.index', ['status' => $status->value]) }}">
                <span>{{ $status->label() }}</span><strong>{{ $counts[$status->value] ?? 0 }}</strong>
            </a>
        @endforeach
    </section>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Konten Jadi</h2>
                <p class="small">{{ $contents->total() }} konten sesuai kriteria saat ini.</p>
            </div>
        </div>
        <div class="panel-body">
            <form method="GET" class="filter-grid" style="grid-template-columns: 1fr 1fr 1fr auto;">
                <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..."
                    aria-label="Cari tema konten">
                <select name="campus">
                    <option value="">Semua kampus</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}" @selected(request('campus') == $campus->id)>{{ $campus->code }}</option>
                    @endforeach
                </select>
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach ([\App\ContentStatus::Done, \App\ContentStatus::Scheduled, \App\ContentStatus::Uploaded] as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
            @if ($contents->isEmpty())
                <p class="empty-state">Belum ada konten jadi yang dikirim. Klik tombol "+ Kirim Konten Jadi" untuk memulai.
                </p>
            @else
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tema Konten</th>
                                <th>Kampus</th>
                                <th>Platform</th>
                                <th>Tanggal Publikasi</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($contents as $content)
                                <tr>
                                    <td>{{ $content->content_code }}</td>
                                    <td><strong>{{ $content->title }}</strong></td>
                                    <td>{{ $content->campus->code }}</td>
                                    <td>{{ $content->platforms->pluck('name')->join(', ') }}</td>
                                    <td>{{ $content->publication_date->translatedFormat('d M Y') }}</td>
                                    <td><span class="badge primary">{{ $content->status->label() }}</span></td>
                                    <td><a href="{{ route('task-force.show', $content) }}" class="btn btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $contents->links() }}
            @endif
        </div>
    </section>
@endsection
