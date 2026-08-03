<x-layouts::app :title="$title">
    @php($heading = __($title))
    @php($subheading = $section === 'communications' ? __('Announcements and alerts with public/member visibility controls.') : __('Notices, events, and marketplace posts.'))
    @php($actionHref = route('admin.'.$section.'.create'))
    @php($actionLabel = __('Add '.$title))
    @include('admin.partials.header')

    <div class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm"><thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300"><tr><th class="p-3">Title</th><th class="p-3">Type</th><th class="p-3">Visibility</th><th class="p-3">Status</th><th class="p-3">Published</th><th class="p-3"></th></tr></thead><tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
            @forelse($posts as $post)
                <tr><td class="p-3 font-medium">{{ $post->title }}</td><td class="p-3">{{ $post->type->label() }}</td><td class="p-3">{{ ucfirst($post->visibility ?? 'members') }}</td><td class="p-3">{{ ucfirst($post->moderation_status->value) }}</td><td class="p-3">{{ $post->published_at?->format('Y-m-d') ?: '-' }}</td><td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.'.$section.'.edit', $post) }}">Edit</a></td></tr>
            @empty
                <tr><td colspan="6" class="p-6 text-center text-zinc-500">No {{ strtolower($title) }} yet.</td></tr>
            @endforelse
        </tbody></table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
</x-layouts::app>
