<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Attiva il secondo fattore') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 mb-4">
                    {{ __('Inquadra questo codice con un\'app come Google Authenticator o Aegis, poi inserisci il codice a 6 cifre per confermare.') }}
                </p>

                <div class="mb-4">{!! $qrCodeSvg !!}</div>

                <p class="text-xs text-gray-500 mb-4">{{ __('Oppure inserisci manualmente questa chiave') }}: <code>{{ $secret }}</code></p>

                <form method="POST" action="{{ route('two-factor.store') }}" class="flex gap-2">
                    @csrf
                    <x-text-input name="code" inputmode="numeric" autocomplete="one-time-code" class="flex-1" required autofocus />
                    <x-primary-button>{{ __('Conferma') }}</x-primary-button>
                </form>
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
        </div>
    </div>
</x-app-layout>
