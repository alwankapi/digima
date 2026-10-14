@extends('layouts.app')
@section('description', 'Review konten yang telah selesai diproduksi oleh Editor.')
@section('content')
<section class="summary-grid master-summary">
    <a class="summary-card active" href="{{ route('content-planning.review') }}">
        <span>Total Review</span>
        <strong>{{ $contents->total() }}</strong>
    </a>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Konten untuk Review</h2>
            <p class="small">Konten dengan status For Review dan Revision milik Anda.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="GET" class="filter-grid">
            <input name="search" value="{{ request('search') }}" placeholder="Cari tema konten..." aria-label="Cari tema konten">
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        @if($contents->isEmpty())
        <div class="empty-state">
            <p>Tidak ada konten yang perlu direview saat ini.</p>
        </div>
        @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tema Konten</th>
                        <th>Editor</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($contents as $content)
                    <tr>
                        <td>{{ $content->content_code }}</td>
                        <td>
                            <strong>{{ $content->title }}</strong>
                            <br><span class="small">{{ $content->campus->code }} · {{ $content->type->name }}</span>
                        </td>
                        <td>{{ $content->editor?->name ?? '—' }}</td>
                        <td>
                            <span class="badge {{ $content->status === App\ContentStatus::ForReview ? 'primary' : 'warning' }}">
                                {{ $content->status->label() }}
                            </span>
                        </td>
                        <td>
                            <a class="btn btn-sm" href="{{ route('content-planning.review.show', $content) }}">Review</a>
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
