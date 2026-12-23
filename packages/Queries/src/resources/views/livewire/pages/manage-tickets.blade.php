    <div class="space-y-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-950 dark:text-white">Queries</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Submit and track resident queries.</p>
            </div>

            <label class="text-sm font-medium text-zinc-700 dark:text-zinc-200">
                Status
                <select wire:model.live="filter" class="mt-1 w-full rounded-md border-zinc-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <option value="all">All tickets</option>
                    @foreach($states as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @if (session('status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid gap-6 xl:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]">
            @can('create', \Packages\Queries\Models\QueryTicket::class)
                <form wire:submit="create" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div>
                        <h2 class="text-lg font-semibold">New query</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Add the category, subject, description, and any supporting files.</p>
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

                    <label class="block text-sm font-medium">
                        Subject
                        <input wire:model="subject" type="text" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" maxlength="160">
                        @error('subject') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        Description
                        <textarea wire:model="description" rows="6" class="mt-1 w-full rounded-md border-zinc-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                        @error('description') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <label class="block text-sm font-medium">
                        Attachments
                        <input wire:model="attachments" type="file" multiple class="mt-1 w-full rounded-md border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <span class="mt-1 block text-xs text-zinc-500">Up to 5 files, 10 MB each.</span>
                        @error('attachments') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        @error('attachments.*') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    </label>

                    <button type="submit" class="inline-flex items-center rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200">
                        Submit query
                    </button>
                </form>
            @endcan

            <div class="space-y-4">
                <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                            <tr>
                                <th class="p-3">Subject</th>
                                <th class="hidden p-3 md:table-cell">Category</th>
                                <th class="hidden p-3 lg:table-cell">Resident</th>
                                <th class="p-3">State</th>
                                <th class="p-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse($tickets as $ticket)
                                <tr @class(['bg-zinc-50 dark:bg-zinc-800' => $selectedTicket?->id === $ticket->id])>
                                    <td class="p-3">
                                        <div class="font-medium">{{ $ticket->subject }}</div>
                                        <div class="mt-1 text-xs text-zinc-500">#{{ $ticket->id }} · {{ $ticket->created_at->diffForHumans() }}</div>
                                    </td>
                                    <td class="hidden p-3 md:table-cell">{{ $ticket->categoryLabel() }}</td>
                                    <td class="hidden p-3 lg:table-cell">{{ $ticket->resident->name }}</td>
                                    <td class="p-3">
                                        <span class="inline-flex rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                            {{ $ticket->state->label() }}
                                        </span>
                                    </td>
                                    <td class="p-3 text-right">
                                        <button type="button" wire:click="selectTicket({{ $ticket->id }})" class="text-sm font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400">
                                            View
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-6 text-center text-zinc-500">No query tickets yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $tickets->links() }}</div>

                @if($selectedTicket)
                    <section class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div>
                                <div class="text-xs font-medium uppercase text-zinc-500">Ticket #{{ $selectedTicket->id }}</div>
                                <h2 class="mt-1 text-xl font-semibold">{{ $selectedTicket->subject }}</h2>
                                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $selectedTicket->description }}</p>
                            </div>
                            <span class="inline-flex w-fit rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                {{ $selectedTicket->state->label() }}
                            </span>
                        </div>

                        <dl class="grid gap-3 text-sm md:grid-cols-3">
                            <div><dt class="text-zinc-500">Category</dt><dd class="font-medium">{{ $selectedTicket->categoryLabel() }}</dd></div>
                            <div><dt class="text-zinc-500">Resident</dt><dd class="font-medium">{{ $selectedTicket->resident->name }}</dd></div>
                            <div><dt class="text-zinc-500">Assigned to</dt><dd class="font-medium">{{ $selectedTicket->assignee?->name ?? 'Unassigned' }}</dd></div>
                        </dl>

                        @can('assign', $selectedTicket)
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

                        <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            @foreach($states as $value => $label)
                                @if($selectedTicket->state::getMorphClass() !== $value)
                                    @can($value === 'closed' ? 'close' : 'update', $selectedTicket)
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
                                    @forelse($selectedTicket->attachments as $attachment)
                                        <a href="{{ $attachment->url() }}" target="_blank" class="block rounded-md border border-zinc-200 px-3 py-2 text-sm hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                            {{ $attachment->original_name }}
                                        </a>
                                    @empty
                                        <p class="text-sm text-zinc-500">No attachments.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div>
                                <h3 class="font-medium">Activity</h3>
                                <div class="mt-3 space-y-3">
                                    @forelse($selectedTicket->activitiesAsSubject->sortByDesc('created_at')->take(8) as $activity)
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
