<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>

    <body class="bg-gray-100 text-gray-900">
        {{-- NAVBAR --}}
        <header class="absolute top-0 left-0 w-full z-50 bg-black/80 backdrop-blur-md xl:bg-black/40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">

                <a href="{{ route('home') }}" class="flex min-w-0 flex-1 items-center gap-3 xl:flex-none">
                    <img src="{{ asset('images/logo/logo.png') }}" alt="Riebeeck Village HOA" class="h-10 w-auto shrink-0 rounded-3xl shadow-2xl">
                    <span class="min-w-0 text-base sm:text-xl xl:text-2xl font-bold text-blue-400 tracking-wide">Riebeeck Village HOA</span>
                </a>
                <button id="public-menu-toggle" type="button" class="xl:hidden flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/30 text-white focus-visible:outline-2 focus-visible:outline-white" aria-controls="public-menu" aria-expanded="false" aria-label="Open menu">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div id="public-menu" class="max-h-[calc(100dvh-5rem)] overflow-y-auto hidden w-full flex-col gap-5 border-t border-white/20 py-4 xl:flex xl:w-auto xl:flex-row xl:items-center xl:gap-6 xl:border-0 xl:py-0">
                    {{-- Menu --}}
                    <nav aria-label="Main navigation" class="flex flex-col gap-1 text-white font-medium xl:flex-row xl:items-center xl:gap-6">
                        <a href="{{ route('home') }}" class="block rounded-lg px-3 py-3 hover:text-blue-300 transition xl:px-0 xl:py-2">
                            Home
                        </a>

                        <a href="{{ route('community.about') }}" class="block rounded-lg px-3 py-3 hover:text-blue-300 transition xl:px-0 xl:py-2">
                            Community
                        </a>

                        <a href="{{ route('documents') }}" class="block rounded-lg px-3 py-3 hover:text-blue-300 transition xl:px-0 xl:py-2">
                            Documents
                        </a>

                        <a href="{{ route('notices') }}" class="block rounded-lg px-3 py-3 hover:text-blue-300 transition xl:px-0 xl:py-2">
                            Notices
                        </a>

                        <a href="{{ route('contact') }}" class="block rounded-lg px-3 py-3 hover:text-blue-300 transition xl:px-0 xl:py-2">
                            Contact
                        </a>

                    </nav>

                    {{-- LOGIN --}}
                    @if (Route::has('login'))
                        <div class="flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="bg-white/20 backdrop-blur-md border border-white/30 text-white px-5 py-2 rounded-xl hover:bg-white/30 transition">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="text-white hover:text-blue-300 transition">
                                    Log in
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="bg-emerald-600 px-4 py-2 rounded-xl text-white hover:bg-emerald-700 transition">
                                        Sign up
                                    </a>
                                @endif
                            @endauth

                        </div>
                    @endif
                </div>
            </div>
        </header>
        <script>
            (() => {
                const toggle = document.getElementById('public-menu-toggle');
                const menu = document.getElementById('public-menu');
                const setOpen = (open) => {
                    menu.classList.toggle('hidden', !open);
                    menu.classList.toggle('flex', open);
                    toggle.setAttribute('aria-expanded', String(open));
                    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
                };
                toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                        setOpen(false);
                        toggle.focus();
                    }
                });
                document.addEventListener('click', (event) => {
                    if (!event.target.closest('header') || event.target.closest('#public-menu a')) setOpen(false);
                });
                window.matchMedia('(min-width: 80rem)').addEventListener('change', () => setOpen(false));
            })();
        </script>

        {{ $slot }}

        {{-- FOOTER --}}
        <footer class="bg-gray-900 text-gray-300 py-10">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-4">
                <div>
                    © {{ date('Y') }} Riebeeck Village HOA. All rights reserved.
                </div>
                <div class="flex gap-6 text-sm">
                    <a href="{{ route('privacy') }}" class="hover:text-white">Privacy</a>
                    <a href="{{ route('terms') }}" class="hover:text-white">Terms</a>
                    <a href="{{ route('contact') }}" class="hover:text-white">Support</a>
                </div>
            </div>
        </footer>

        @if (Route::has('login'))
            <div class="h-14.5 hidden lg:block"></div>
        @endif
    </body>
</html>
