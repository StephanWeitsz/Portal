<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <section class="w-full max-w-xl space-y-6">
                <div class="space-y-2">
                    <div class="text-sm font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $code }}</div>
                    <h1 class="text-3xl font-semibold">{{ $title }}</h1>
                    <p class="text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $message }}</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="button" onclick="window.close(); setTimeout(() => { if (!window.closed) history.length > 1 ? history.back() : window.location.assign('{{ route(auth()->check() ? 'dashboard' : 'home') }}') }, 150)" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        Close
                    </button>
                    <button type="button" onclick="history.length > 1 ? history.back() : window.location.assign('{{ route(auth()->check() ? 'dashboard' : 'home') }}')" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">
                        Back
                    </button>
                    <a href="{{ route(auth()->check() ? 'dashboard' : 'home') }}" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        {{ auth()->check() ? 'Dashboard' : 'Portal home' }}
                    </a>
                </div>
            </section>
        </main>
    </body>
</html>
