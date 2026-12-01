<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">{{ __('Autenticazione a due fattori') }}</h2>
        <p class="mt-1 text-sm text-gray-600">{{ __('Richiede un codice dalla tua app di autenticazione a ogni accesso.') }}</p>
    </header>

    <div class="mt-4">
        @if ($user->two_factor_enabled)
            <p class="text-sm text-green-600 mb-4">{{ __('Attiva.') }}</p>
            <form method="POST" action="{{ route('two-factor.destroy') }}">
                @csrf
                @method('DELETE')
                <x-danger-button>{{ __('Disattiva') }}</x-danger-button>
            </form>
        @else
            <a href="{{ route('two-factor.create') }}" class="underline text-sm">{{ __('Attiva il secondo fattore') }}</a>
        @endif
    </div>
</section>
