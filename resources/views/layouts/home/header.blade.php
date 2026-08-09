<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>

    <body class="bg-gray-100 text-gray-900">
        {{-- NAVBAR --}}
        <header class="absolute top-0 left-0 w-full z-50 bg-black/40 backdrop-blur-md">
            <div class="max-w-7xl mx-auto px-6 py-5 flex items-center justify-between">
                
                {{-- Logo --}}
                <div>
                    <img src="{{ asset('images/logo/logo.png') }}" alt="Modern Estate" class="rounded-3xl shadow-2xl h-10 w-auto">
                </div>
                <div>    
                    <h1 class="text-2xl font-bold text-blue-400 tracking-wide"> Riebeeck Village HOA</h1>
                </div>
                
                {{-- Menu --}}
                <nav class="flex items-center gap-8 text-white font-medium">
                    <a href="{{ route('home') }}" class="hover:text-blue-300 transition">
                        Home
                    </a>
                    
                    <a href="{{ route('community.about') }}" class="hover:text-blue-300 transition">
                        Community
                    </a>

                    <a href="{{ route('documents') }}" class="hover:text-blue-300 transition">
                        Documents
                    </a>

                    <a href="{{ route('notices') }}" class="hover:text-blue-300 transition">
                        Notices
                    </a>
                    
                    <a href="{{ route('contact') }}" class="hover:text-blue-300 transition">
                        Contact
                    </a>
                
                </nav>
                    
                {{-- LOGIN --}}
                @if (Route::has('login'))
                    <div class="flex items-center gap-3">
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
        </header>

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
