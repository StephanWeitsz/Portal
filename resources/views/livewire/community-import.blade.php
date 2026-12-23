<div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
    <flux:heading size="lg">Import {{ $definition['label'] }}</flux:heading>
    <p class="text-sm text-neutral-600 dark:text-neutral-300">Upload a CSV file (maximum 2 MB). Existing records are updated where matched. {{ $type === 'rules' ? 'HOA rules can be imported independently of property records.' : 'Import properties first, then households, residents and vehicles.' }}</p>
    <p class="text-sm">CSV columns: <code>{{ implode(', ', $definition['headers']) }}</code>. {{ $definition['help'] }}</p>
    <div class="space-y-1 text-sm">
        <a href="{{ asset('samples/imports/'.$type.'.csv') }}" download="{{ $type }}-sample.csv" class="block w-fit font-medium text-blue-600 underline dark:text-blue-400">Download sample CSV</a>
        <a href="{{ route('admin.import-exports.download', $type) }}" class="block w-fit font-medium text-blue-600 underline dark:text-blue-400">Download current table CSV</a>
        <p class="text-neutral-600 dark:text-neutral-300">Replace the example row with your own data. {{ $type === 'rules' ? 'Quote descriptions containing commas or line breaks. Use draft to review rules before publishing.' : 'Property IDs, addresses and residents must match your existing records.' }}</p>
    </div>
    <form wire:submit="runImport" class="space-y-3">
        <label class="block text-sm font-medium">
            CSV file
            <input type="file" wire:model="file" accept=".csv,.txt" class="mt-1 block w-full" required>
        </label>
        @error('file') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @if (in_array($type, ['residents', 'vehicles', 'rules'], true))
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="dryRun"> Preview only (do not save changes)</label>
        @endif
        <button type="submit" wire:loading.attr="disabled" wire:target="file,runImport" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-60 dark:bg-white dark:text-zinc-900">Run import</button>
        <span wire:loading wire:target="file,runImport" class="text-sm" role="status">Uploading or running import…</span>
    </form>
    @if ($successful !== null)
        <div role="status" class="space-y-2">
            <p class="text-sm font-medium">{{ $successful ? 'Import finished successfully.' : ($type === 'rules' ? 'Import failed. No rule changes were saved; see the report below.' : 'Import finished with errors. Some rows may have been saved; see the report below.') }}</p>
            <pre class="max-h-96 overflow-auto whitespace-pre-wrap rounded-md bg-neutral-100 p-3 text-xs dark:bg-neutral-950">{{ $output }}</pre>
        </div>
    @endif
</div>
