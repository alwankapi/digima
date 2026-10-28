<!doctype html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4169E1">
        <title>{{ $title }} — DIGIMA</title>
        <link rel="icon" href="{{ asset('images/digima-logo.png') }}">@vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="m-0 bg-gray-50 text-slate-900">
        @php $user = auth()->user(); @endphp
        <a class="fixed -top-24 z-[100] p-3 bg-white focus:top-2.5" href="#main-content">Lewati ke konten</a>
        <button class="fixed inset-0 bg-blue-950/30 z-[35]" id="sidebarShade" aria-label="Tutup navigasi"
            hidden></button>
        <aside
            class="fixed top-0 bottom-0 left-0 w-60 bg-white border-r border-gray-200 px-3.5 py-6 flex flex-col z-40 -translate-x-full lg:translate-x-0 transition-transform duration-150"
            id="sidebar" aria-label="Navigasi utama"><a class="flex gap-3 items-center px-3 text-blue-950"
                href="{{ route(auth()->user()->role->value . '.dashboard') }}"><img class="w-8 h-8 object-contain"
                    src="{{ asset('images/digima-logo.png') }}" alt="Logo resmi DIGIMA"><span><b
                        class="block text-xl tracking-wide font-extrabold">DIGIMA</b><small
                        class="block text-[8px] tracking-widest font-bold text-slate-500">CONTENT
                        MANAGEMENT</small></span></a>
            <div class="text-[10px] text-slate-400 tracking-widest font-bold mt-8  mx-3 mb-2.5">WORKSPACE</div>
            <nav>
                @foreach ($user->role->menu() as $key => $label)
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
                            'asset-library' => route('asset-library.index'),
                            default => route('workspace', ['role' => $user->role->value, 'page' => $key]),
                        };
                    @endphp
                    <a class="flex gap-3 items-center my-1.5 px-3 py-2.5 rounded-lg text-sm font-semibold {{ $page === $key ? 'text-blue-600 bg-blue-50 font-bold' : 'text-slate-600 hover:bg-blue-50/50' }}"
                        href="{{ $destination }}" @if ($page === $key) aria-current="page" @endif><x-icon
                            :name="$key" /><span>{{ $label }}</span></a>
                @endforeach
            </nav>
            <div class="mt-auto pt-4 px-2.5 border-t border-gray-100"><span
                    class="inline-flex items-center gap-1.5 px-2 py-1 text-[11px] font-semibold rounded-md border bg-blue-50 border-blue-200 text-blue-600">{{ $user->role->label() }}</span>
                <p class="text-[11px] text-slate-500 mt-2.5">{{ $user->role->description() }}</p>
            </div>
        </aside>
        <div class="ml-0 lg:ml-60">
            <header class="h-17 border-b border-gray-200 bg-white flex justify-between items-center px-4 md:px-7 gap-3 md:gap-5"><button
                    type="button" id="mobileMenu"
                    class="w-9 h-9 inline-flex items-center justify-center border-0 rounded-lg bg-transparent text-slate-600 lg:hidden hover:bg-blue-50"
                    aria-label="Buka navigasi" aria-expanded="false" aria-controls="sidebar"><x-icon
                        name="menu" /></button>
                <div class="text-sm font-bold text-blue-950 mr-auto"><span
                        class="lg:hidden">{{ $title }}</span><span
                        class="hidden lg:inline">{{ $title }}</span><span
                        class="text-slate-400 font-normal ml-4 hidden lg:inline">/ &nbsp;
                        {{ $user->role->label() }}</span></div>
                <div class="flex items-center gap-5">
                    @php($notifications = $user->notifications()->latest()->limit(30)->get())
                    <details class="relative">
                        <summary
                            class="w-9 h-9 inline-flex items-center justify-center border-0 rounded-lg bg-transparent text-slate-600 relative hover:bg-blue-50 cursor-pointer list-none"
                            aria-label="Notifikasi"><x-icon name="bell" />
                            @if ($user->unreadNotifications()->exists())
                                <span class="absolute top-1 right-1 bg-red-600 w-1.5 h-1.5 rounded-full"></span>
                            @endif
                        </summary>
                        <section
                            class="absolute right-0 top-[calc(100%+15px)] w-[calc(100vw-2rem)] max-w-[350px] border border-gray-200 bg-white rounded-xl shadow-lg z-50 p-4"
                            aria-label="Notifikasi">
                            <h2 class="text-[15px] text-blue-950 m-0 mb-3">Notifikasi</h2>
                            <div class="flex gap-2 border-b border-gray-200 mb-3.5" role="tablist"
                                aria-label="Filter notifikasi"><button
                                    class="border-0 bg-transparent text-slate-400 py-2 text-xs aria-selected:text-blue-600 aria-selected:border-b-2 aria-selected:border-blue-600"
                                    role="tab" aria-selected="true"
                                    data-notification-filter="all">Semua</button><button
                                    class="border-0 bg-transparent text-slate-400 py-2 text-xs aria-selected:text-blue-600 aria-selected:border-b-2 aria-selected:border-blue-600"
                                    role="tab" aria-selected="false" data-notification-filter="unread">Belum
                                    dibaca</button><button
                                    class="border-0 bg-transparent text-slate-400 py-2 text-xs aria-selected:text-blue-600 aria-selected:border-b-2 aria-selected:border-blue-600"
                                    role="tab" aria-selected="false" data-notification-filter="read">Dibaca</button>
                            </div>
                            <div class="max-h-80 overflow-auto">
                                @foreach ($notifications as $notification)
                                    <article class="py-3 border-b border-gray-100 text-xs"
                                        data-read="{{ $notification->read_at ? 'read' : 'unread' }}">
                                        <b>{{ $notification->data['title'] ?? 'Notifikasi DIGIMA' }}</b>
                                        <p class="my-1">{{ $notification->data['message'] ?? '' }}</p><time
                                            class="block text-[10px] text-slate-500">{{ $notification->created_at->format('d/m/Y H:i') }}</time>
                                    </article>
                                @endforeach
                                <p class="text-xs text-slate-500" id="notificationEmpty"
                                    @if ($notifications->isNotEmpty()) hidden @endif>
                                    Belum ada notifikasi.</p>
                            </div>
                            <div class="flex gap-2.5 justify-between mt-3.5">
                                <form method="POST" action="{{ route('notifications.read') }}">@csrf<button
                                        class="border-0 bg-transparent text-blue-700 text-[11px] p-0">Tandai semua
                                        dibaca</button></form>
                                <form method="POST" action="{{ route('notifications.clear') }}">@csrf
                                    @method('DELETE')<button
                                        class="border-0 bg-transparent text-blue-700 text-[11px] p-0">Hapus yang
                                        dibaca</button></form>
                            </div>
                        </section>
                    </details>
                    <details class="relative">
                        <summary
                            class="flex gap-2.5 items-center border-0 bg-transparent text-left p-0 cursor-pointer list-none">
                            <span
                                class="w-9 h-9 rounded-full bg-blue-100 text-blue-600 grid place-items-center text-xs font-bold">{{ $user->initials() }}</span><span
                                class="hidden lg:block"><b
                                    class="block text-xs text-blue-950">{{ $user->name }}</b><small
                                    class="block text-[10px] text-slate-500">{{ $user->role->label() }}</small></span><x-icon
                                name="chevron" class="w-3.5" /></summary>
                        <div
                            class="absolute right-0 top-[calc(100%+15px)] w-[200px] sm:w-[230px] border border-gray-200 bg-white rounded-xl shadow-lg z-50 p-2">
                            <a class="block w-full text-left border-0 rounded-lg bg-white p-2.5 text-sm text-slate-600 hover:bg-blue-50"
                                href="{{ route('profile.edit') }}">Edit Profile</a><button type="button"
                                class="block w-full text-left border-0 rounded-lg bg-white p-2.5 text-sm text-slate-600 hover:bg-blue-50"
                                data-open-logout>Logout</button></div>
                    </details>
                </div>
            </header>
            <main id="main-content" class="p-4 md:p-7 pb-10 max-w-[1800px]">
                @if (session('success'))
                    <div class="bg-green-50 text-green-800 border border-green-200 rounded-lg px-4 py-3 mb-5"
                        role="status">{{ session('success') }}</div>
                @endif
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 sm:gap-5 mb-6">
                    <div class="flex items-center gap-3.5 min-w-0"><span
                            class="flex items-center justify-center shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-xl bg-gradient-to-br from-blue-50 to-blue-100 text-blue-600 border border-blue-200 shadow-sm"><x-icon
                                :name="$page" class="w-5 h-5 sm:w-6 sm:h-6" /></span>
                        <div class="min-w-0">
                            <div
                                class="text-[9px] sm:text-[10px] font-extrabold text-slate-500 uppercase tracking-widest flex items-center gap-2 before:content-[''] before:w-1.5 before:h-1.5 before:bg-blue-600 before:rounded-full">
                                {{ $user->role->label() }} Workspace</div>
                            <h1 class="text-xl sm:text-[27px] leading-tight text-blue-950 tracking-tight font-bold my-1 sm:my-2">
                                {{ $title }}</h1>
                            <p class="text-xs sm:text-sm text-slate-500 my-1 hidden sm:block">@yield('description')</p>
                        </div>
                    </div>
                    
                </div>
                @if ($errors->any())
                    <div class="bg-green-50 text-green-800 border border-green-200 rounded-lg px-4 py-3 mb-5"
                        role="alert"><strong>Perubahan gagal. Periksa input berikut:</strong>
                        <ul class="mt-2 ml-4 list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
        <dialog
            class="fixed inset-0 m-auto border border-gray-200 rounded-xl max-w-[430px] w-[calc(100%-32px)] p-6 text-slate-900 shadow-lg backdrop:bg-blue-950/40"
            id="logoutDialog" aria-labelledby="logoutTitle">
            <h2 class="text-[19px] mb-2.5" id="logoutTitle">Keluar dari DIGIMA?</h2>
            <p class="my-1 text-slate-600">Sesi Anda akan diakhiri. Masuk kembali untuk melanjutkan pekerjaan.</p>
            <div class="flex gap-2.5 items-center justify-end mt-6"><button type="button"
                    class="inline-flex gap-2 items-center justify-center border border-gray-300 rounded-lg bg-white min-h-10 px-4 text-sm font-semibold text-slate-600 hover:bg-gray-50"
                    data-close-dialog>Batal</button>
                <form method="POST" action="{{ route('logout') }}">@csrf<button
                        class="inline-flex gap-2 items-center justify-center border border-blue-600 rounded-lg bg-blue-600 min-h-10 px-4 text-sm font-semibold text-white hover:bg-blue-700">Ya,
                        Keluar</button></form>
            </div>
        </dialog>
    </body>

</html>
