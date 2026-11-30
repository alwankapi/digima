<!doctype html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4169E1">
        <title>{{ $title }} — DIGIMA</title>
        <link rel="icon" href="{{ asset('images/digima-logo.png') }}">
        <script>
            window.authUserId = {{ auth()->id() }};
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="m-0 bg-gray-50 text-slate-900">
        @php $user = auth()->user(); @endphp
        <a class="fixed -top-24 z-[100] p-3 bg-white focus:top-2.5" href="#main-content">Lewati ke konten</a>
        <button class="fixed inset-0 bg-blue-950/30 z-[35]" id="sidebarShade" aria-label="Tutup navigasi"
            hidden></button>
        <aside
            class="fixed top-0 bottom-0 left-0 {{ ($editorDashboard ?? false) ? 'w-[236px] min-[701px]:translate-x-0' : 'w-60 lg:translate-x-0' }} bg-white border-r border-gray-200 px-3.5 py-6 flex flex-col overflow-y-auto overscroll-contain z-40 -translate-x-full transition-transform duration-150"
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
        <div class="ml-0 {{ ($editorDashboard ?? false) ? 'min-[701px]:ml-[236px] [&_a:focus-visible]:ring-2 [&_a:focus-visible]:ring-blue-600 [&_summary:focus-visible]:ring-2 [&_summary:focus-visible]:ring-blue-600' : 'lg:ml-60' }}">
            <header class="{{ ($editorDashboard ?? false) ? 'sticky top-0 z-30' : '' }} min-h-17 border-b border-gray-200 bg-white flex flex-wrap items-center gap-3 px-4 py-3 md:flex-nowrap md:px-7 md:py-0"><button
                    type="button" id="mobileMenu"
                    class="size-11 shrink-0 sm:size-9 inline-flex items-center justify-center border-0 rounded-lg bg-transparent text-slate-600 {{ ($editorDashboard ?? false) ? 'min-[701px]:hidden' : 'lg:hidden' }} hover:bg-blue-50"
                    aria-label="Buka navigasi" aria-expanded="false" aria-controls="sidebar"><x-icon
                        name="menu" /></button>
                <div class="min-w-0 flex-1 text-sm font-bold text-blue-950 md:mr-auto"><h1 class="truncate">{{ $title }}</h1><p
                        class="text-slate-400 text-xs font-normal mt-0.5 hidden lg:block">{{ $user->role->label() }}@if ($editorDashboard ?? false) · {{ $user->name }}@endif</p></div>
                <div class="flex shrink-0 items-center gap-2 sm:gap-5">
                    <x-notification-dropdown :user="$user" />
                    <details class="relative">
                         <summary
                            class="flex gap-2.5 items-center border-0 bg-transparent min-h-11 sm:min-h-9 text-left p-0 cursor-pointer list-none">
                            <span
                                class="w-9 h-9 rounded-full bg-blue-100 text-blue-600 grid place-items-center text-xs font-bold">{{ $user->initials() }}</span><span
                                class="hidden sm:block"><b
                                    class="block text-xs text-blue-950 truncate max-w-[120px] lg:max-w-none">{{ $user->name }}</b><small
                                    class="block text-[10px] text-slate-500">{{ $user->role->label() }}</small></span><x-icon
                                name="chevron" class="hidden sm:block w-3.5" /></summary>
                        <div
                            class="absolute right-0 top-[calc(100%+15px)] w-[200px] sm:w-[230px] border border-gray-200 bg-white rounded-xl shadow-lg z-50 p-2">
                            <a class="block w-full text-left border-0 rounded-lg bg-white p-2.5 text-sm text-slate-600 hover:bg-blue-50"
                                href="{{ route('profile.edit') }}">Edit Profile</a><button type="button"
                                class="block w-full text-left border-0 rounded-lg bg-white p-2.5 text-sm text-slate-600 hover:bg-blue-50"
                                data-open-logout>Logout</button></div>
                    </details>
                </div>
            </header>
            @auth
                <x-message-toaster />
            @endauth
            <main id="main-content" class="{{ ($editorDashboard ?? false) ? 'p-3.5 min-[601px]:p-7' : 'p-4 md:p-7' }} pb-10 max-w-[1800px]">
                @if (session('success'))
                    <div class="bg-green-50 text-green-800 border border-green-200 rounded-lg px-4 py-3 mb-5 flex items-start gap-3"
                        role="status">
                        <svg class="size-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="bg-red-50 text-red-800 border border-red-200 rounded-lg px-4 py-3 mb-5 flex items-start gap-3"
                        role="alert">
                        <svg class="size-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="15" y1="9" x2="9" y2="15"></line>
                            <line x1="9" y1="9" x2="15" y2="15"></line>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if (session('warning'))
                    <div class="bg-amber-50 text-amber-800 border border-amber-200 rounded-lg px-4 py-3 mb-5 flex items-start gap-3"
                        role="alert">
                        <svg class="size-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                @endif
                
                @if ($errors->any())
                    <div class="bg-red-50 text-red-800 border border-red-200 rounded-lg px-4 py-3 mb-5"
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
        @stack('scripts')
    </body>

</html>
