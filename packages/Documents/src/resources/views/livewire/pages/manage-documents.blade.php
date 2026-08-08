<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">Documents</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Committee document register for SOPs, security layouts, policies, and shared reference material.</p>
        </div>

        @can('create', \Packages\Documents\Models\CommitteeDocument::class)
            <button type="button" wire:click="create" class="rounded-md bg-zinc-900 px-3 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">New document</button>
        @endcan
    </div>

    @if (session('status'))
        <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(340px,440px)]">
        <div class="space-y-6">
            @if($showForm)
                <form wire:submit="save" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingDocumentId ? 'Edit document' : 'New document' }}</h2>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Category
                            <input wire:model="category" type="text" list="document-categories" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <datalist id="document-categories">
                                @foreach($categories as $categoryOption)
                                    <option value="{{ $categoryOption }}"></option>
                                @endforeach
                            </datalist>
                            @error('category') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Review date
                            <input wire:model="reviewDate" type="date" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('reviewDate') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Title
                        <input wire:model="title" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Description
                        <textarea wire:model="description" rows="4" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                        @error('description') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Status
                            <select wire:model="status" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>

                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Storage
                            <select wire:model.live="storageProvider" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @foreach($storageProviders as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('storageProvider') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    @if($storageProvider === \Packages\Documents\Models\CommitteeDocument::PROVIDER_LOCAL)
                        <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Portal file
                            <input wire:model="documentFile" type="file" class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @error('documentFile') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </label>
                    @else
                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200 md:col-span-2">Document URL
                                <input wire:model="externalUrl" type="url" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="https://docs.google.com/...">
                                @error('externalUrl') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>

                            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Document ID
                                <input wire:model="externalDocumentId" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @error('externalDocumentId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>

                            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Folder
                                <input wire:model="externalFolder" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                @error('externalFolder') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white dark:bg-white dark:text-zinc-900">Save document</button>
                        <button type="button" wire:click="cancel" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Cancel</button>
                    </div>
                </form>
            @endif

            <div class="rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="grid gap-3 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700 md:grid-cols-[minmax(0,1fr)_150px_150px_180px]">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Search
                        <input wire:model.live.debounce.300ms="search" type="search" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Title, category, text, or document ID">
                    </label>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Category
                        <select wire:model.live="categoryFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="all">All</option>
                            @foreach($categories as $categoryOption)
                                <option value="{{ $categoryOption }}">{{ $categoryOption }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Status
                        <select wire:model.live="statusFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="all">All</option>
                            @foreach($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">Storage
                        <select wire:model.live="providerFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="all">All</option>
                            @foreach($storageProviders as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($documents as $document)
                        <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $document->title }}</div>
                                <div class="mt-1 flex flex-wrap gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                                    <span>{{ $document->category }}</span>
                                    <span>{{ $document->storageProviderLabel() }}</span>
                                    <span>Review {{ $document->review_date?->format('Y-m-d') ?? 'not set' }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $document->statusLabel() }}</span>
                                <button type="button" wire:click="selectDocument({{ $document->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-sm text-zinc-500">No documents found.</div>
                    @endforelse
                </div>

                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    {{ $documents->links() }}
                </div>
            </div>
        </div>

        <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            @if($selectedDocument)
                <div class="space-y-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-zinc-500">{{ $selectedDocument->category }}</p>
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $selectedDocument->title }}</h2>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedDocument->storageProviderLabel() }}</p>
                        </div>
                        <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $selectedDocument->statusLabel() }}</span>
                    </div>

                    @if($selectedDocument->description)
                        <p class="whitespace-pre-line text-sm leading-6 text-zinc-700 dark:text-zinc-200">{{ $selectedDocument->description }}</p>
                    @endif

                    <dl class="grid gap-3 text-sm text-zinc-700 dark:text-zinc-200">
                        <div>
                            <dt class="font-medium text-zinc-500">Review date</dt>
                            <dd>{{ $selectedDocument->review_date?->format('Y-m-d') ?? 'Not set' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-zinc-500">Document ID</dt>
                            <dd>{{ $selectedDocument->external_document_id ?: 'Not set' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-zinc-500">Folder</dt>
                            <dd>{{ $selectedDocument->external_folder ?: 'Not set' }}</dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap gap-2">
                        @if($selectedDocument->accessUrl())
                            <a href="{{ $selectedDocument->accessUrl() }}" target="_blank" rel="noopener" class="rounded-md border border-blue-300 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:text-blue-300 dark:hover:bg-blue-950">Open</a>
                        @endif
                        @can('update', $selectedDocument)
                            <button type="button" wire:click="edit({{ $selectedDocument->id }})" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Edit</button>
                        @endcan
                        @can('approve', $selectedDocument)
                            @if($selectedDocument->status !== \Packages\Documents\Models\CommitteeDocument::STATUS_PUBLISHED)
                                <button type="button" wire:click="publish({{ $selectedDocument->id }})" class="rounded-md border border-green-300 px-3 py-2 text-sm font-medium text-green-700 hover:bg-green-50 dark:border-green-900 dark:text-green-300 dark:hover:bg-green-950">Publish</button>
                            @endif
                            @if($selectedDocument->status !== \Packages\Documents\Models\CommitteeDocument::STATUS_ARCHIVED)
                                <button type="button" wire:click="archive({{ $selectedDocument->id }})" wire:confirm="Archive this document?" class="rounded-md border border-amber-300 px-3 py-2 text-sm font-medium text-amber-700 hover:bg-amber-50 dark:border-amber-900 dark:text-amber-300 dark:hover:bg-amber-950">Archive</button>
                            @endif
                        @endcan
                        @can('delete', $selectedDocument)
                            <button type="button" wire:click="delete({{ $selectedDocument->id }})" wire:confirm="Delete this document?" class="rounded-md border border-red-300 px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">Delete</button>
                        @endcan
                    </div>

                    <div class="border-t border-zinc-200 pt-4 text-sm text-zinc-500 dark:border-zinc-700">
                        Last updated by {{ $selectedDocument->updater?->name ?? $selectedDocument->creator?->name ?? 'System' }} on {{ $selectedDocument->updated_at?->format('Y-m-d H:i') }}.
                    </div>
                </div>
            @else
                <div class="text-sm text-zinc-500">Select a document to view details.</div>
            @endif
        </aside>
    </div>
</div>
