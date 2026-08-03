<div class="mx-auto max-w-3xl space-y-6 p-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900">{{ $post?->exists ? 'Edit post' : 'Create post' }}</h1>
        <p class="text-sm text-gray-600">Marketplace ads are sent to moderation and expire after seven days.</p>
    </div>

    <form wire:submit="save" class="space-y-5">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Type</label>
            <select wire:model.live="type" class="w-full rounded-md border-gray-300">
                @foreach ($types as $postType)
                    <option value="{{ $postType->value }}">{{ $postType->label() }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Title</label>
            <input wire:model="title" type="text" class="w-full rounded-md border-gray-300">
            @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700">Details</label>
            <textarea wire:model="body" rows="8" class="w-full rounded-md border-gray-300"></textarea>
            @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($type === 'poll')
            <div class="space-y-3 rounded-lg border border-gray-200 p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-medium text-gray-800">Poll options</h2>
                    <button type="button" wire:click="addPollOption" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm">Add option</button>
                </div>
                @foreach ($pollOptions as $index => $option)
                    <div class="flex gap-2">
                        <input wire:model="pollOptions.{{ $index }}" type="text" class="min-w-0 flex-1 rounded-md border-gray-300">
                        <button type="button" wire:click="removePollOption({{ $index }})" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm">Remove</button>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($type === 'marketplace_ad')
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700">Images</label>
                <input wire:model="images" type="file" multiple accept="image/*" class="w-full rounded-md border border-gray-300 p-2">
                @error('images.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input wire:model="commentsEnabled" type="checkbox" class="rounded border-gray-300">
            Allow comments
        </label>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white">Save</button>
            <a href="{{ route('community.posts.index') }}" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700">Cancel</a>
        </div>
    </form>
</div>
