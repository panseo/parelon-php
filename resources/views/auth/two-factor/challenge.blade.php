<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Inserisci il codice a 6 cifre della tua app di autenticazione.') }}
    </div>

    <form method="POST" action="{{ route('two-factor.challenge.store') }}">
        @csrf

        <div>
            <x-input-label for="code" :value="__('Codice')" />
            <x-text-input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" class="block mt-1 w-full" required autofocus />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>{{ __('Verifica') }}</x-primary-button>
        </div>
    </form>
</x-guest-layout>
