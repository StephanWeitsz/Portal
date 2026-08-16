<x-layouts::app :title="$post->exists ? __('Edit '.$title) : __('Add '.$title)">
    @php($heading = $post->exists ? __('Edit '.$title) : __('Add '.$title))
    @php($subheading = $section === 'communications' ? __('Approve, reject, hide, or expire communications and marketplace ads.') : __('Create and manage general posts, notices, and polls.'))
    @php($actionHref = route('admin.'.$section.'.index'))
    @php($actionLabel = __('Back to '.$title))
    @include('admin.partials.header')

    <form method="POST" action="{{ $post->exists ? route('admin.'.$section.'.update', $post) : route('admin.'.$section.'.store') }}" class="max-w-4xl space-y-4">
        @csrf @if($post->exists) @method('PUT') @endif
        <div class="grid gap-4 md:grid-cols-3">
            <label class="block text-sm font-medium">Type<select name="type" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('type', $post->type?->value ?? $types[0]->value) === $type->value)>{{ $type->label() }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Visibility<select name="visibility" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach(['members' => 'Members only', 'public' => 'Public', 'committee' => 'Committee only'] as $value => $label)<option value="{{ $value }}" @selected(old('visibility', $post->visibility ?? 'members') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium">Status<select name="moderation_status" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('moderation_status', $post->moderation_status?->value ?? 'approved') === $status->value)>{{ ucfirst($status->value) }}</option>@endforeach</select></label>
        </div>
        <label class="block text-sm font-medium">Title<input name="title" value="{{ old('title', $post->title) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900" required></label>
        <label class="block text-sm font-medium">Body<textarea name="body" rows="10" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900">{{ old('body', $post->body) }}</textarea></label>
        <div class="grid gap-4 md:grid-cols-2"><label class="block text-sm font-medium">Publish date<input name="published_at" type="datetime-local" value="{{ old('published_at', $post->published_at?->format('Y-m-d\\TH:i')) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"></label><label class="block text-sm font-medium">Expiry date<input name="expires_at" type="datetime-local" value="{{ old('expires_at', $post->expires_at?->format('Y-m-d\\TH:i')) }}" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-900"></label></div>
        <div class="flex flex-wrap gap-4"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="featured" value="1" @checked(old('featured', $post->featured))> Featured</label><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="comments_enabled" value="1" @checked(old('comments_enabled', $post->comments_enabled))> Comments enabled</label></div>
        @include('admin.partials.errors')
        <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-md bg-zinc-900 px-4 py-2 text-white dark:bg-white dark:text-zinc-900">Save {{ strtolower($title) }}</button>
            <a href="{{ route('admin.'.$section.'.index') }}" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Back</a>
        </div>
    </form>
</x-layouts::app>
