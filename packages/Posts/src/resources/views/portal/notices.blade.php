<x-layouts::home.header :title="$title ?? null">
    <div class="bg-gray-100 pt-24 pb-16 text-gray-900 [overflow-wrap:anywhere]">
        <div class="mx-auto max-w-5xl px-6">
            <div class="mt-4 sm:mt-10 mb-10 text-center">
                <h1 class="text-3xl sm:text-4xl font-bold">Public Notices</h1>
                <p class="mx-auto mt-4 max-w-3xl text-lg text-gray-600">Official Riebeeck Village HOA notices and communications approved for public viewing.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                @forelse($posts as $post)
                    <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        @if($post->images->isNotEmpty())
                            <div class="grid gap-1 {{ $post->images->count() > 1 ? 'grid-cols-2' : '' }}">
                                @foreach($post->images->take(4) as $image)
                                    <img src="{{ $image->url() }}" alt="" class="aspect-video w-full object-cover">
                                @endforeach
                            </div>
                        @endif

                        <div class="space-y-4 p-6">
                            <div class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">{{ $post->type->label() }}</span>
                                @if($post->featured)
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">Featured</span>
                                @endif
                                <span>{{ $post->published_at?->format('d M Y') ?? $post->created_at->format('d M Y') }}</span>
                            </div>

                            <div>
                                <h2 class="text-2xl font-semibold">{{ $post->title }}</h2>
                                <p class="mt-2 text-sm text-gray-500">
                                    By {{ $post->author?->name ?? 'Riebeeck Village HOA' }}
                                    @if($post->expires_at)
                                        <span> · Expires {{ $post->expires_at->format('d M Y') }}</span>
                                    @endif
                                </p>
                            </div>

                            @if($post->body)
                                <div class="prose max-w-none text-gray-700">{!! nl2br(e($post->body)) !!}</div>
                            @endif

                            <div class="flex flex-wrap gap-4 border-t border-gray-100 pt-4 text-xs text-gray-500">
                                <span>{{ $post->comments_count }} comments</span>
                                <span>{{ $post->reactions_count }} reactions</span>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border bg-white p-8 text-center text-gray-600 shadow-sm md:col-span-2">No public notices have been published yet.</div>
                @endforelse
            </div>

            <div class="mt-8">{{ $posts->links() }}</div>
        </div>
    </div>
</x-layouts::home.header>
