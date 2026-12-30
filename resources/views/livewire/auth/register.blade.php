<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Resident registration')" :description="__('Choose your property and submit your details for verification')" />

        <p class="rounded-lg bg-blue-50 p-4 text-sm text-blue-950 dark:bg-blue-950 dark:text-blue-100">
            Property owners and primary tenants can register here. If you live with an owner or primary tenant, ask them to invite you through Residents.
            <a href="{{ route('contact') }}#contact-form" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">Contact the managing agent<span class="sr-only"> (opens in a new tab)</span></a> if you need help.
        </p>
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <div class="block text-sm font-medium text-zinc-700 dark:text-zinc-200" data-property-search data-search-url="{{ route('register.properties.search') }}">
                <label for="property_search">{{ __('Property') }}</label>
                <input id="property_search" name="property_search" type="search" required data-property-input value="{{ old('property_search') }}" autocomplete="off" aria-describedby="property_hint" class="mt-1 w-full" placeholder="{{ __('Search for your property') }}">
                <p id="property_hint" class="mt-1 text-xs">{{ __('Type at least 3 letters or numbers, then select your property from the list.') }}</p>
                <input type="hidden" name="property_id" data-property-id value="{{ old('property_id') }}">
                <div data-property-results class="mt-1 hidden max-h-44 overflow-auto rounded-md border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-950"></div>
                <div data-property-empty class="mt-1 hidden rounded-md border border-zinc-200 px-3 py-2 text-sm text-zinc-500 dark:border-zinc-700">{{ __('No matching properties found.') }}</div>
                @error('property_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <flux:input
                name="phone"
                :label="__('Phone')"
                :value="old('phone')"
                type="text"
                autocomplete="tel"
                :placeholder="__('Mobile or landline')"
            />

            <flux:input
                name="id_number"
                :label="__('ID or passport number')"
                :value="old('id_number')"
                type="text"
                :placeholder="__('Optional')"
            />

            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                {{ __('Registration type') }}
                <select id="registration-type" name="occupancy_type" required class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-950">
                    <option value="">{{ __('Select occupancy type') }}</option>
                    @foreach(\App\Models\ResidentApplication::registrationOccupancyTypes() as $value => $label)
                        <option value="{{ $value }}" @selected(old('occupancy_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('occupancy_type') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                <span id="owner-question">Do you currently live at this property?
                    <select name="owner_residence" class="mt-1 mb-4 w-full rounded-md dark:bg-zinc-950">
                        <option value="">Select residency</option>
                        @foreach(\App\Models\ResidentApplication::RESIDENCE as $key => $label)
                            <option value="{{ $key }}" @selected(old('owner_residence') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('owner_residence') <span class="text-red-600">{{ $message }}</span> @enderror
                </span>
            </label>
            <script>
                (() => {
                    const type = document.getElementById('registration-type');
                    const question = document.getElementById('owner-question');
                    const update = () => {
                        question.hidden = type.value !== 'owner';
                        question.querySelector('select').required = !question.hidden;
                        question.querySelector('select').disabled = question.hidden;
                        document.getElementById('proof-label').textContent = ({
                            owner: 'Rates account or proof of ownership',
                            tenant: 'Lease agreement or proof of tenancy'
                        })[type.value] || 'Proof of ownership or tenancy';
                    };
                    type.addEventListener('change', update);
                    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', update) : setTimeout(update);
                })();
            </script>
            <label class="block text-sm font-medium">
                <span id="proof-label">Proof of ownership or tenancy</span>
                <input name="proof_document" type="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm">
                <span class="mt-1 block text-xs">{{ __('Choose a PDF, JPG, PNG or WebP file up to 5 MB.') }}</span>
                @error('proof_document') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200">
                {{ __('Resident details (optional)') }}
                <textarea name="application_notes" rows="4" class="mt-1 w-full rounded-md border-zinc-300 dark:bg-zinc-950" placeholder="{{ __('Add move-in date, previous owner/tenant, or other relevant details') }}">{{ old('application_notes') }}</textarea>
                @error('application_notes') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
            </label>

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Submit for verification') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>

        <script>
            document.querySelectorAll('[data-property-search]').forEach((wrapper) => {
                const input = wrapper.querySelector('[data-property-input]');
                const propertyId = wrapper.querySelector('[data-property-id]');
                const results = wrapper.querySelector('[data-property-results]');
                const empty = wrapper.querySelector('[data-property-empty]');
                const searchUrl = wrapper.dataset.searchUrl;
                let timer;

                const hideResults = () => {
                    results.classList.add('hidden');
                    empty.classList.add('hidden');
                    results.innerHTML = '';
                };

                input.addEventListener('input', () => {
                    propertyId.value = '';
                    clearTimeout(timer);
                    const query = input.value.trim();

                    if (query.length < 3) {
                        hideResults();
                        return;
                    }

                    timer = setTimeout(async () => {
                        const response = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const payload = await response.json();
                        const properties = payload.data || [];

                        results.innerHTML = '';
                        if (properties.length === 0) {
                            results.classList.add('hidden');
                            empty.classList.remove('hidden');
                            return;
                        }

                        empty.classList.add('hidden');
                        properties.forEach((property) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'block w-full px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800';
                            button.textContent = property.label;
                            button.addEventListener('click', () => {
                                input.value = property.label;
                                propertyId.value = property.id;
                                hideResults();
                            });
                            results.appendChild(button);
                        });
                        results.classList.remove('hidden');
                    }, 300);
                });
            });
        </script>
    </div>
</x-layouts::auth>
