<details class="relative dropdown notification-dropdown" data-notifications data-sound-url="{{ asset('notification.wav') }}" data-token="{{ csrf_token() }}">
    <summary class="notification-toggle" aria-label="Notifikasi" aria-expanded="false" aria-controls="notificationPanel">
        <x-icon name="bell" />
        @php($unreadCount = $notifications->where('read', false)->count())
        <span class="notification-badge" data-notification-badge @if (!$unreadCount) hidden @endif>{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
    </summary>
    <section class="notification-panel" id="notificationPanel" aria-labelledby="notificationTitle">
        <header class="notification-header">
            <h2 id="notificationTitle">Notifikasi</h2>
            <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-blue-600 disabled:opacity-50" data-notification-sound aria-pressed="true" aria-label="Matikan suara notifikasi" title="Matikan suara notifikasi">
                <span data-sound-icon="on"><x-icon name="volume" class="size-5" /></span>
                <span data-sound-icon="off" hidden><x-icon name="volume-off" class="size-5" /></span>
            </button>
            <div class="notification-tabs" role="tablist" aria-label="Filter notifikasi">
                @foreach (['all' => 'Semua', 'unread' => 'Belum dibaca', 'read' => 'Dibaca'] as $mode => $label)
                    <button type="button" role="tab" id="notificationTab-{{ $mode }}" aria-controls="notificationList" aria-selected="{{ $mode === 'all' ? 'true' : 'false' }}" tabindex="{{ $mode === 'all' ? 0 : -1 }}" data-notification-filter="{{ $mode }}" data-label="{{ $label }}">{{ $label }} ({{ $mode === 'all' ? $notifications->count() : $notifications->where('read', $mode === 'read')->count() }})</button>
                @endforeach
            </div>
        </header>
        <div class="notification-list" id="notificationList" role="tabpanel" aria-labelledby="notificationTab-all" tabindex="0">
            @foreach ($notifications->groupBy('group') as $group => $items)
                <section data-notification-group>
                    <h3 class="notification-group-title">{{ $group }}</h3>
                    @foreach ($items as $item)
                        <article class="notification-item" data-notification-item data-read="{{ $item['read'] ? 'read' : 'unread' }}" data-read-url="{{ route('notifications.mark-read', $item['id']) }}" data-delete-url="{{ route('notifications.destroy', $item['id']) }}">
                            <span class="notification-icon" data-tone="{{ $item['tone'] }}"><x-icon :name="$item['icon']" /></span>
                            <a class="notification-link" href="{{ $item['url'] ?? '#' }}" data-notification-open @if (!$item['url']) data-no-url @endif>
                                <span class="notification-item-title">{{ $item['title'] }}</span>
                                @if ($item['description'])
                                    <span class="notification-description" title="{{ $item['description'] }}">{{ $item['description'] }}</span>
                                @endif
                                <time datetime="{{ $item['datetime'] }}" title="{{ $item['full_date'] }}">{{ $item['time'] }}</time>
                            </a>
                            <span class="notification-unread-dot" aria-label="Belum dibaca" @if ($item['read']) hidden @endif></span>
                            <div class="notification-item-actions">
                                <button type="button" data-notification-action="read" aria-label="Tandai dibaca: {{ $item['title'] }}" @if ($item['read']) hidden @endif><x-icon name="check" /></button>
                                <button type="button" data-notification-action="delete" aria-label="Hapus notifikasi: {{ $item['title'] }}"><x-icon name="close" /></button>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endforeach
            <div class="notification-empty" data-notification-empty @if ($notifications->isNotEmpty()) hidden @endif><x-icon name="bell-off" /><p>Belum ada notifikasi</p></div>
        </div>
        <footer class="notification-footer">
            <button type="button" data-notification-bulk="read" data-url="{{ route('notifications.read') }}">Tandai semua dibaca</button>
            <button type="button" data-notification-bulk="delete" data-url="{{ route('notifications.clear') }}">Hapus yang dibaca</button>
        </footer>
        <p class="notification-feedback" role="status" aria-live="polite" data-notification-feedback hidden></p>
    </section>
</details>