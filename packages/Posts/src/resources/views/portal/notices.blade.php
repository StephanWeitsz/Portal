<x-layouts::home.header :title="$title ?? null">
    <div class="bg-gray-100 py-16 text-gray-900">
        <div class="mx-auto max-w-5xl px-6">
            <div class="mt-10 mb-10 text-center">
                <h1 class="text-4xl font-bold">Public Notices</h1>
                <p class="mx-auto mt-4 max-w-3xl text-lg text-gray-600">Official Riebeeck Village HOA notices and communications approved for public viewing.</p>
            </div>

            <div class="space-y-6">
                @forelse($posts as $post)
                    <article class="rounded-2xl border bg-white p-8 shadow-sm">
                        <div class="mb-3 flex flex-wrap items-center gap-3 text-sm text-gray-500">
                            <span class="rounded-full bg-gray-100 px-3 py-1">{{ $post->type->label() }}</span>
                            <span>{{ $post->published_at?->format('d M Y') ?? $post->created_at->format('d M Y') }}</span>
                        </div>
                        <h2 class="text-2xl font-semibold">{{ $post->title }}</h2>
                        @if($post->body)
                            <div class="prose mt-4 max-w-none text-gray-700">{!! nl2br(e($post->body)) !!}</div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border bg-white p-8 text-center text-gray-600 shadow-sm">No public notices have been published yet.</div>
                @endforelse
            </div>

            <div class="mt-8">{{ $posts->links() }}</div>
        </div>
    </div>
</x-layouts::home.header>
