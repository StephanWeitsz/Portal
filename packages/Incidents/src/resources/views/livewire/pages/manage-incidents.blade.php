<div class="space-y-6">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-950 dark:text-white">Incidents</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Record and manage the incident register.</p>
        </div>

        @can('export', \Packages\Incidents\Models\IncidentReport::class)
            <a href="{{ route('incidents.export') }}" class="inline-flex rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Export CSV</a>
        @endcan
    </div>

    @if (session('status'))
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]">
        @can('create', \Packages\Incidents\Models\IncidentReport::class)
            <form wire:submit="create" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div>
                    <h2 class="text-lg font-semibold">New incident</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Capture WhatsApp, phone, email, in-person, or portal reports.</p>
                </div>

                <label class="block text-sm font-medium">
                    Category
                    <select wire:model="category" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach($categories as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                @if(auth()->user()?->can('incidents.assign') || auth()->user()?->can('incidents.close') || auth()->user()?->can('incidents.delete'))
                    <label class="block text-sm font-medium">
                        Source
                        <select wire:model="source" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            @foreach($sources as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('source') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                @endif

                <label class="block text-sm font-medium">
                    Severity
                    <select wire:model="severity" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach($severities as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('severity') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    Title
                    <input wire:model="title" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="160">
                    @error('title') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    Description
                    <textarea wire:model="description" rows="5" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                    @error('description') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    Location
                    <input wire:model="location" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="180">
                    @error('location') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    Property
                    <select wire:model="propertyId" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">No linked property</option>
                        @foreach($properties as $property)
                            <option value="{{ $property->id }}">{{ $property->property_number }}{{ $property->street ? ' - '.$property->street : '' }}</option>
                        @endforeach
                    </select>
                    @error('propertyId') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                @if(auth()->user()?->can('incidents.assign') || auth()->user()?->can('incidents.close') || auth()->user()?->can('incidents.delete'))
                    <label class="block text-sm font-medium">
                        Reporter name
                        <input wire:model="reporterName" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="160">
                        @error('reporterName') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        Reporter contact
                        <input wire:model="reporterContact" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="160">
                        @error('reporterContact') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>
                @endif

                <label class="block text-sm font-medium">
                    Occurred at
                    <input wire:model="occurredAt" type="datetime-local" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('occurredAt') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium">
                    Attachments
                    <input wire:model="attachments" type="file" multiple class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    <span class="mt-1 block text-xs text-zinc-500">Up to 8 files, 10 MB each.</span>
                    @error('attachments') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    @error('attachments.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                </label>

                <button type="submit" class="inline-flex items-center rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                    Record incident
                </button>
            </form>
        @endcan

        <div class="space-y-4">
            <div class="grid gap-3 rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 md:grid-cols-3">
                <label class="text-sm font-medium">
                    Search
                    <input wire:model.live.debounce.300ms="search" type="search" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </label>
                <label class="text-sm font-medium">
                    Status
                    <select wire:model.live="filter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="all">All incidents</option>
                        @foreach($states as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium">
                    Category
                    <select wire:model.live="categoryFilter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="all">All categories</option>
                        @foreach($categories as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                        <tr>
                            <th class="p-3">Incident</th>
                            <th class="hidden p-3 md:table-cell">Category</th>
                            <th class="hidden p-3 lg:table-cell">Reporter</th>
                            <th class="p-3">State</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($incidents as $incident)
                            <tr @class(['bg-zinc-50 dark:bg-zinc-800' => $selectedIncident?->id === $incident->id])>
                                <td class="p-3">
                                    <div class="font-medium">{{ $incident->title }}</div>
                                    <div class="mt-1 text-xs text-zinc-500">{{ $incident->reference_number }} · {{ $incident->reported_at?->diffForHumans() ?? $incident->created_at->diffForHumans() }}</div>
                                </td>
                                <td class="hidden p-3 md:table-cell">{{ $incident->categoryLabel() }} · {{ $incident->severityLabel() }}</td>
                                <td class="hidden p-3 lg:table-cell">{{ $incident->reporterDisplayName() }}</td>
                                <td class="p-3">
                                    <span class="inline-flex rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ $incident->state->label() }}
                                    </span>
                                </td>
                                <td class="p-3 text-right">
                                    <button type="button" wire:click="selectIncident({{ $incident->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">View</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-6 text-center text-zinc-500">No incidents recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $incidents->links() }}</div>

            @if($selectedIncident)
                <section class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div>
                            <div class="text-xs font-medium uppercase text-zinc-500">{{ $selectedIncident->reference_number }}</div>
                            <h2 class="mt-1 text-xl font-semibold">{{ $selectedIncident->title }}</h2>
                            <p class="mt-2 whitespace-pre-line text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedIncident->description }}</p>
                        </div>
                        <span class="inline-flex w-fit rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $selectedIncident->state->label() }}</span>
                    </div>

                    <dl class="grid gap-3 text-sm md:grid-cols-4">
                        <div><dt class="text-zinc-500">Category</dt><dd class="font-medium">{{ $selectedIncident->categoryLabel() }}</dd></div>
                        <div><dt class="text-zinc-500">Severity</dt><dd class="font-medium">{{ $selectedIncident->severityLabel() }}</dd></div>
                        <div><dt class="text-zinc-500">Source</dt><dd class="font-medium">{{ $selectedIncident->sourceLabel() }}</dd></div>
                        <div><dt class="text-zinc-500">Location</dt><dd class="font-medium">{{ $selectedIncident->location ?: 'Not specified' }}</dd></div>
                        <div><dt class="text-zinc-500">Property</dt><dd class="font-medium">{{ $selectedIncident->property?->property_number ?? 'Not linked' }}</dd></div>
                        <div><dt class="text-zinc-500">Reported by</dt><dd class="font-medium">{{ $selectedIncident->reporterDisplayName() }}</dd></div>
                        <div><dt class="text-zinc-500">Reporter contact</dt><dd class="font-medium">{{ $selectedIncident->reporter_contact ?: 'Not specified' }}</dd></div>
                        <div><dt class="text-zinc-500">Assigned to</dt><dd class="font-medium">{{ $selectedIncident->assignee?->name ?? 'Unassigned' }}</dd></div>
                        <div><dt class="text-zinc-500">Occurred</dt><dd class="font-medium">{{ $selectedIncident->occurred_at?->format('Y-m-d H:i') ?? 'Not specified' }}</dd></div>
                    </dl>

                    @can('assign', $selectedIncident)
                        <form wire:submit="assign" class="flex flex-col gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700 md:flex-row md:items-end">
                            <label class="flex-1 text-sm font-medium">
                                Assign
                                <select wire:model="assignedToId" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <option value="">Unassigned</option>
                                    @foreach($staffUsers as $staffUser)
                                        <option value="{{ $staffUser->id }}">{{ $staffUser->name }}</option>
                                    @endforeach
                                </select>
                                @error('assignedToId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <button class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Save assignment</button>
                        </form>
                    @endcan

                    @can('update', $selectedIncident)
                        <form wire:submit="saveOutcome" class="grid gap-4 border-t border-zinc-200 pt-4 dark:border-zinc-700 md:grid-cols-2">
                            <label class="text-sm font-medium">
                                Actions taken
                                <textarea wire:model="actionsTaken" rows="4" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                            </label>
                            <label class="text-sm font-medium">
                                Resolution
                                <textarea wire:model="resolution" rows="4" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                            </label>
                            <div class="md:col-span-2">
                                <button class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Save outcome</button>
                            </div>
                        </form>
                    @else
                        @if($selectedIncident->actions_taken || $selectedIncident->resolution)
                            <dl class="grid gap-4 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700 md:grid-cols-2">
                                <div><dt class="font-medium">Actions taken</dt><dd class="mt-1 whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $selectedIncident->actions_taken ?: 'None recorded' }}</dd></div>
                                <div><dt class="font-medium">Resolution</dt><dd class="mt-1 whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $selectedIncident->resolution ?: 'None recorded' }}</dd></div>
                            </dl>
                        @endif
                    @endcan

                    <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        @foreach($states as $value => $label)
                            @if($selectedIncident->state::getMorphClass() !== $value)
                                @can($value === 'closed' ? 'close' : 'update', $selectedIncident)
                                    <button type="button" wire:click="changeState('{{ $value }}')" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                        Mark {{ strtolower($label) }}
                                    </button>
                                @endcan
                            @endif
                        @endforeach
                    </div>

                    <div class="grid gap-5 border-t border-zinc-200 pt-4 dark:border-zinc-700 lg:grid-cols-2">
                        <div>
                            <h3 class="font-medium">Attachments</h3>
                            <div class="mt-3 space-y-2">
                                @forelse($selectedIncident->attachments as $attachment)
                                    <a href="{{ $attachment->url() }}" target="_blank" class="block rounded-md border border-zinc-200 px-3 py-2 text-sm hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">{{ $attachment->original_name }}</a>
                                @empty
                                    <p class="text-sm text-zinc-500">No attachments.</p>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <h3 class="font-medium">Activity</h3>
                            <div class="mt-3 space-y-3">
                                @forelse($selectedIncident->activitiesAsSubject->sortByDesc('created_at')->take(8) as $activity)
                                    <div class="text-sm">
                                        <div class="font-medium">{{ ucfirst($activity->description) }}</div>
                                        <div class="text-xs text-zinc-500">{{ $activity->causer?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</div>
                                    </div>
                                @empty
                                    <p class="text-sm text-zinc-500">No activity yet.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
