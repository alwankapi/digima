<!doctype html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4169E1">
        <title>Masuk — DIGIMA</title>
        <link rel="icon" href="{{ asset('images/digima-logo.png') }}">@vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-screen bg-[#F7F9FC]">
        <main
            class="min-h-screen flex items-center justify-center py-12 px-9 relative overflow-hidden before:content-[''] before:absolute before:w-[520px] before:h-[520px] before:rounded-full before:bg-[#EEF3FF] before:-left-[330px] before:-top-[300px] before:pointer-events-none after:content-[''] after:absolute after:w-[430px] after:h-[430px] after:rounded-full after:border after:border-[#E7EDFC] after:-right-[310px] after:-bottom-[300px] after:pointer-events-none md:py-12 md:px-9 sm:py-[26px] sm:px-[18px] max-[480px]:p-0 max-[480px]:items-stretch max-[480px]:bg-white max-[480px]:before:hidden max-[480px]:after:hidden">
            <section
                class="w-full max-w-[1160px] min-h-[680px] grid grid-cols-[.9fr_1.1fr] bg-white border border-[#E6EBF3] rounded-[18px] shadow-[0_2px_6px_rgba(15,23,42,.025),0_18px_48px_rgba(23,37,84,.07)] overflow-hidden relative z-[1] md:min-h-[630px] max-[820px]:grid-cols-1 max-[820px]:max-w-[560px] max-[820px]:min-h-0 max-[480px]:min-h-screen max-[480px]:border-0 max-[480px]:rounded-none max-[480px]:shadow-none"
                aria-label="Login DIGIMA">
                <aside class="pt-[46px] px-11 pb-9 bg-[#F5F8FF] border-r border-[#E8EEF9] flex flex-col min-w-0 md:pt-[38px] md:px-[34px] md:pb-[30px] sm:pt-[26px] sm:px-[30px] sm:pb-[22px] sm:border-r-0 sm:border-b sm:border-b-[#E8EEF9] max-[480px]:pt-6 max-[480px]:px-[22px] max-[480px]:pb-5"
                    aria-label="Informasi DIGIMA">
                    <a class="flex items-center gap-[13px] no-underline text-inherit w-max max-w-full sm:w-auto sm:max-w-none" href="#login"
                        aria-label="DIGIMA — halaman masuk">
                        <img class="w-[58px] h-[58px] block shrink-0 object-contain sm:w-[46px] sm:h-[46px] max-[480px]:w-[42px] max-[480px]:h-[42px]"
                            src="{{ asset('images/digima-logo.png') }}" alt="Logo resmi DIGIMA">
                        <span>
                            <span
                                class="block text-[19px] leading-[1.2] font-extrabold tracking-[.14em] text-[#172554] sm:text-[17px] max-[480px]:text-[16px]">DIGIMA</span>
                            <span
                                class="block mt-1 text-[10px] leading-[1.45] tracking-[.08em] uppercase text-[#64748B] max-w-[190px] sm:text-[9px]">Content
                                Planning &amp; Management System</span>
                        </span>
                    </a>
                    <div class="mt-auto mb-auto pt-[54px] pb-[52px] max-w-[410px] sm:mt-0 sm:mb-0 sm:pt-[26px] sm:pb-1 sm:max-w-none max-[480px]:pt-[22px] max-[480px]:pb-0.5">
                        <div
                            class="inline-flex items-center gap-2 border border-[#C7D7FF] bg-white text-[#3157C8] px-[11px] py-[7px] rounded-full text-[10px] font-extrabold tracking-[.1em] uppercase sm:text-[9px]">
                            <span class="h-[7px] w-[7px] rounded-full bg-[#4169E1]"></span> Content workspace</div>
                        <h1
                            class="mt-[22px] mb-[14px] text-[34px] leading-[1.22] tracking-[-.04em] text-[#172554] font-bold max-w-[390px] md:text-[31px] sm:text-[25px] sm:mt-[15px] sm:mb-2 sm:max-w-none max-[480px]:text-[23px]">
                            Satu ruang untuk mengelola konten kampus.</h1>
                        <p class="m-0 text-[#475569] text-sm leading-[1.8] max-w-[360px] sm:text-xs sm:leading-[1.7] sm:max-w-[440px] max-[480px]:max-w-[330px]">Rencanakan, kelola produksi,
                            dan pantau proses konten dalam satu workspace yang terpusat.</p>
                        <div class="mt-[34px] grid grid-cols-3 gap-[10px] md:gap-[7px] sm:mt-[17px] sm:max-w-[440px] max-[480px]:hidden" aria-label="Alur kerja konten">
                            <div
                                class="border border-[#E2EAF8] bg-[rgba(255,255,255,.82)] rounded-[10px] px-[11px] py-[13px] min-h-[84px] md:px-[9px] md:py-3 sm:min-h-[65px] sm:px-[9px]">
                                <div
                                    class="w-[25px] h-[25px] rounded-[7px] bg-[#EEF3FF] text-[#4169E1] flex items-center justify-center text-[10px] font-extrabold mb-[10px] sm:mb-1.5">
                                    01</div>
                                <div class="text-[11px] font-bold text-[#334155] whitespace-nowrap">Perencanaan</div>
                            </div>
                            <div
                                class="border border-[#E2EAF8] bg-[rgba(255,255,255,.82)] rounded-[10px] px-[11px] py-[13px] min-h-[84px] md:px-[9px] md:py-3 sm:min-h-[65px] sm:px-[9px]">
                                <div
                                    class="w-[25px] h-[25px] rounded-[7px] bg-[#EEF3FF] text-[#4169E1] flex items-center justify-center text-[10px] font-extrabold mb-[10px] sm:mb-1.5">
                                    02</div>
                                <div class="text-[11px] font-bold text-[#334155] whitespace-nowrap">Produksi</div>
                            </div>
                            <div
                                class="border border-[#E2EAF8] bg-[rgba(255,255,255,.82)] rounded-[10px] px-[11px] py-[13px] min-h-[84px] md:px-[9px] md:py-3 sm:min-h-[65px] sm:px-[9px]">
                                <div
                                    class="w-[25px] h-[25px] rounded-[7px] bg-[#EEF3FF] text-[#4169E1] flex items-center justify-center text-[10px] font-extrabold mb-[10px] sm:mb-1.5">
                                    03</div>
                                <div class="text-[11px] font-bold text-[#334155] whitespace-nowrap">Publikasi</div>
                            </div>
                        </div>
                    </div>
                    <div class="text-[11px] text-[#64748B] flex items-center gap-[9px] sm:hidden"><span
                            class="w-[22px] h-px bg-[#B9C8E8] inline-block"></span><span>Workspace internal
                            DIGIMA</span></div>
                </aside>

                <section class="flex items-center justify-center pt-[52px] px-16 pb-11 bg-white min-w-0 md:pt-[42px] md:px-[42px] sm:pt-8 sm:px-[30px] sm:pb-7 max-[480px]:pt-[30px] max-[480px]:px-[22px] max-[480px]:pb-7 max-[480px]:items-start" id="login">
                    <div class="w-full max-w-[390px] sm:max-w-none max-[480px]:max-w-[420px] max-[480px]:mx-auto">
                        <div class="text-[11px] text-[#64748B] font-bold tracking-[.1em] uppercase mb-[14px]">Akses akun
                        </div>
                        <h2 class="text-[27px] leading-[1.3] tracking-[-.035em] font-bold text-[#172554] m-0 sm:text-2xl max-[480px]:text-[23px]">Selamat
                            Datang di DIGIMA</h2>
                        <p class="text-sm text-[#475569] leading-[1.8] mt-[9px] mb-8 max-w-[360px] sm:mb-6 max-[480px]:mb-6">Masuk untuk
                            melanjutkan ke sistem pengelolaan konten.</p>

                        <div id="formAlert"
                            class="hidden items-start gap-[9px] border border-[#FECACA] rounded-lg bg-[#FEF2F2] text-[#B91C1C] px-[14px] py-[13px] text-xs leading-[1.6] mb-[22px]"
                            role="alert" aria-live="assertive">
                            <svg class="w-[15px] h-[15px] shrink-0 mt-[2px]" viewBox="0 0 20 20" fill="none"
                                aria-hidden="true">
                                <circle cx="10" cy="10" r="8" stroke="currentColor" stroke-width="1.6" />
                                <path d="M10 5.8v4.8M10 13.7h.01" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" />
                            </svg>
                            <span id="alertText"></span>
                        </div>

                        <form id="loginForm" method="POST" action="{{ route('login.store') }}">
                            @csrf
                            <div class="mb-5">
                                <label class="block mb-[6px] text-xs font-bold text-[#334155]"
                                    for="identifier">Email</label>
                                <div class="relative">
                                    <svg class="absolute left-[14px] top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-[#94A3B8] pointer-events-none"
                                        viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="3.5" y="5.5" width="17" height="13" rx="2.2"
                                            stroke="currentColor" stroke-width="1.6" />
                                        <path d="m5 7 7 5.5L19 7" stroke="currentColor" stroke-width="1.6"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <input
                                        class="w-full h-12 border border-[#CBD5E1] rounded-lg bg-white text-[#172033] text-sm pl-11 pr-12 transition-all hover:border-[#94A3B8] focus:outline-none focus:border-[#4169E1] focus:shadow-[0_0_0_3px_rgba(65,105,225,0.13)]"
                                        id="identifier" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                        name="email" type="email" value="{{ old('email') }}"
                                        autocomplete="username" placeholder="Masukkan email" required
                                        aria-describedby="identifierError" spellcheck="false">
                                </div>
                                <div class="hidden text-[#B91C1C] text-[11px] mt-[6px] leading-[1.45] {{ $errors->has('email') ? '!block' : '' }}"
                                    id="identifierError">{{ $errors->first('email') }}</div>
                            </div>

                            <div class="mb-5">
                                <label class="block mb-[6px] text-xs font-bold text-[#334155]" for="password">Kata
                                    Sandi</label>
                                <div class="relative">
                                    <svg class="absolute left-[14px] top-1/2 -translate-y-1/2 w-[18px] h-[18px] text-[#94A3B8] pointer-events-none"
                                        viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <rect x="4.5" y="10" width="15" height="10" rx="2"
                                            stroke="currentColor" stroke-width="1.6" />
                                        <path d="M8 10V7.2a4 4 0 0 1 8 0V10" stroke="currentColor" stroke-width="1.6"
                                            stroke-linecap="round" />
                                        <path d="M12 14v2" stroke="currentColor" stroke-width="1.6"
                                            stroke-linecap="round" />
                                    </svg>
                                    <input
                                        class="w-full h-12 border border-[#CBD5E1] rounded-lg bg-white text-[#172033] text-sm pl-11 pr-12 transition-all hover:border-[#94A3B8] focus:outline-none focus:border-[#4169E1] focus:shadow-[0_0_0_3px_rgba(65,105,225,0.13)]"
                                        id="password" name="password" type="password"
                                        autocomplete="current-password" placeholder="Masukkan kata sandi" required
                                        aria-describedby="passwordError">
                                    <button type="button"
                                        class="absolute right-[7px] top-1/2 -translate-y-1/2 w-[34px] h-[34px] border-0 rounded-md bg-transparent text-[#64748B] flex items-center justify-center hover:bg-[#F1F5F9] hover:text-[#334155] cursor-pointer transition-colors"
                                        id="togglePassword" aria-label="Tampilkan kata sandi" aria-pressed="false"
                                        title="Tampilkan kata sandi">
                                        <svg class="w-[18px] h-[18px]" id="eyeIcon" viewBox="0 0 24 24"
                                            fill="none" aria-hidden="true">
                                            <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"
                                                stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                            <circle cx="12" cy="12" r="2.5" stroke="currentColor"
                                                stroke-width="1.6" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="hidden text-[#B91C1C] text-[11px] mt-[6px] leading-[1.45] {{ $errors->has('password') ? '!block' : '' }}"
                                    id="passwordError">{{ $errors->first('password') }}</div>
                            </div>

                            <button id="submitButton"
                                class="h-12 w-full border border-[#4169E1] rounded-lg text-white bg-[#4169E1] text-sm font-bold flex items-center justify-center gap-[10px] mt-[27px] shadow-[0_2px_4px_rgba(49,87,200,.12)] transition-all hover:bg-[#3157C8] hover:border-[#3157C8] hover:shadow-[0_4px_10px_rgba(49,87,200,.18)] active:bg-[#2747A8] active:translate-y-px disabled:opacity-[.88] disabled:cursor-wait group max-[480px]:mt-[23px]"
                                type="submit">
                                <span id="buttonText">Masuk</span>
                                <span
                                    class="hidden w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"
                                    aria-hidden="true"></span>
                                <svg class="w-4 h-4 transition-transform group-hover:translate-x-[2px]"
                                    viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M4.5 10h10.8M10.6 5.4l4.7 4.6-4.7 4.6" stroke="currentColor"
                                        stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </form>

                        <div
                            class="flex items-start gap-[9px] border-t border-[#F1F5F9] mt-[27px] pt-[18px] text-[#64748B] text-[11px] leading-[1.7] max-[480px]:mt-6">
                            <svg class="w-[15px] h-[15px] text-[#64748B] shrink-0 mt-[2px]" viewBox="0 0 20 20"
                                fill="none" aria-hidden="true">
                                <path d="M10 2.5 16 5v4.4c0 3.7-2.5 6.5-6 8.1-3.5-1.6-6-4.4-6-8.1V5l6-2.5Z"
                                    stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                <path d="m7.4 9.8 1.7 1.7 3.5-3.7" stroke="currentColor" stroke-width="1.4"
                                    stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>Gunakan akun DIGIMA yang telah diberikan kepada Anda. Akses sistem mengikuti hak akses
                                akun masing-masing.</span>
                        </div>
                        <div class="mt-9 text-center text-[#94A3B8] text-[10px] tracking-[.02em] sm:mt-[25px] max-[480px]:mt-7"><span
                                class="text-[#64748B] font-bold">DIGIMA</span> &nbsp;·&nbsp; Content Planning &amp;
                            Management System</div>
                    </div>
                </section>
            </section>
        </main>
    </body>

</html>
