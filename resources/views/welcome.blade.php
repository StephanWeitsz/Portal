<x-layouts::home.header :title="$title ?? null">

        {{-- HERO SECTION --}}
        <section class="relative min-h-screen min-h-svh overflow-hidden flex items-center">
            {{-- HERO IMAGE --}}
            
            <img src="{{ asset('images/hero/hero.png') }}" alt="RPV Village" class="absolute inset-0 w-full h-full object-cover" >
            
            {{-- OVERLAY --}}
            <div class="absolute inset-0 bg-black/50">
            </div>
            
            {{-- CONTENT --}}
            <div class="relative z-10 w-full pt-32 pb-16 sm:pt-40 sm:pb-24">
                <div class="max-w-7xl mx-auto px-6 w-full">
                    <div class="max-w-3xl">
                        <div class="inline-flex items-center px-4 py-2 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white mt-2 mb-6">
                            Modern Community Living 
                        </div>
                        <h1 class="text-4xl sm:text-5xl md:text-7xl font-bold text-white leading-tight mb-6">
                            Welcome to the <br> <span class="text-blue-400"> Riebeeck Village HOA </span>
                        </h1>
                        <p class="text-lg sm:text-xl text-gray-200 leading-relaxed mb-10">
                            Access notices, enclosure documents, resident services, visitor management, and community updates from one secure portal.</p>
                        <div class="flex flex-col sm:flex-row sm:flex-wrap gap-4">
                            <a href="#features" class="text-center bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl font-semibold transition shadow-2xl" >
                                Explore Portal 
                            </a>
                            <a href="{{ route('login') }}" class="text-center bg-white/10 backdrop-blur-md border border-white/20 hover:bg-white/20 text-white px-8 py-4 rounded-2xl font-semibold transition" >
                                Resident Login
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="text-center bg-emerald-600 hover:bg-emerald-700 text-white px-8 py-4 rounded-2xl font-semibold transition shadow-2xl" >
                                    Sign up
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
                
        {{-- FEATURES --}}
        <section id="features" class="relative mt-5 z-20">
            <div class="max-w-7xl mx-auto px-6">
                <div class="grid md:grid-cols-3 gap-8">
                    {{-- CARD --}}
                    <div class="bg-white rounded-3xl shadow-2xl p-8 hover:-translate-y-2 transition duration-300">
                        <div class="w-14 h-14 rounded-2xl bg-blue-100 flex items-center justify-center mb-6">
                            <span class="text-2xl">📢</span>
                        </div>
                        <h3 class="text-2xl font-bold mb-4">
                            Community Notices
                        </h3>
                        <p class="text-gray-600 leading-relaxed">
                            Stay updated with important announcements, maintenance schedules, and enclosure news.
                        </p>
                    </div>
                    
                    {{-- CARD --}}
                    <div class="bg-white rounded-3xl shadow-2xl p-8 hover:-translate-y-2 transition duration-300">
                        <div class="w-14 h-14 rounded-2xl bg-blue-100 flex items-center justify-center mb-6">
                            <span class="text-2xl">📄</span>
                        </div>
                        <h3 class="text-2xl font-bold mb-4">
                            Documents
                        </h3>
                        <p class="text-gray-600 leading-relaxed">
                            Membership Form, Access rules, meeting minutes, compliance forms, and enclosure documentation.
                        </p>
                    </div>
                    
                    {{-- CARD --}} 
                    <div class="bg-white rounded-3xl shadow-2xl p-8 hover:-translate-y-2 transition duration-300">
                        <div class="w-14 h-14 rounded-2xl bg-purple-100 flex items-center justify-center mb-6">
                            <span class="text-2xl">🏡</span>
                        </div>
                        <h3 class="text-2xl font-bold mb-4">
                            Resident Services 
                        </h3>
                        <p class="text-gray-600 leading-relaxed">
                            Manage Vehicle Tags, requests, support tickets, and communication with management.
                        </p>
                    </div>
                </div>
            </div>
        </section>
        
        {{-- INFO SECTION --}}
        <section class="py-32">
            <div class="max-w-7xl mx-auto px-6">
                <div class="grid lg:grid-cols-2 gap-20 items-center">
                    <div>
                        <div class="text-blue-600 font-semibold mb-4 uppercase tracking-wider">
                            Smart Community Platform 
                        </div>
                        <h2 class="text-4xl md:text-5xl font-bold leading-tight mb-8">
                            Everything residents need in one secure portal. 
                        </h2>
                        <p class="text-lg text-gray-600 leading-relaxed mb-8">
                            Designed to simplify communication between residents, trustees, management, and security while keeping your community informed and connected.
                        </p>
                        <div class="space-y-4">
                            <div class="flex items-center gap-4">
                                <div class="w-3 h-3 rounded-full bg-blue-500">
                                </div>
                                <span>Vehicle Tag Management</span>
                            </div>

                            <div class="flex items-center gap-4">
                                <div class="w-3 h-3 rounded-full bg-blue-500">
                                </div>
                                <span>Online Notices & Announcements</span>
                            </div>
                            
                            <div class="flex items-center gap-4">
                                <div class="w-3 h-3 rounded-full bg-blue-500">
                                </div>
                                <span>Secure Resident Communication</span>
                            </div>
                        </div>
                    </div>
                    <div class="relative">
                        <img src=" {{ asset('images/hoa/hoaview.png') }}" alt="Riebeeck Village enclosure" class="w-full h-auto rounded-3xl shadow-2xl">
                    </div>
                </div>
            </div>
        </section>

</x-layouts::home.header>