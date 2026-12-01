<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Benvenuto/a, :name. Imposta una password per attivare il tuo account.', ['name' => $member->name]) }}
    </div>

    <form method="POST" action="{{ route('activation.store', ['code' => $code]) }}">
        @csrf

        <!-- Codice Fiscale -->
        <div>
            <x-input-label for="codice_fiscale" :value="__('Codice Fiscale')" />
            <x-text-input id="codice_fiscale" class="block mt-1 w-full uppercase" type="text" name="codice_fiscale" maxlength="16" :value="old('codice_fiscale')" autocomplete="off" />
            <x-input-error :messages="$errors->get('codice_fiscale')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button class="ms-4">
                {{ __('Attiva account') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
