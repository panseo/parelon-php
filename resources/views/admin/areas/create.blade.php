<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Nuova area in :unit', ['unit' => $unit->name]) }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.areas.store', $unit) }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Nome')" />
                        <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name')" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="description" :value="__('Descrizione')" />
                        <textarea id="description" name="description" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('description') }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="quorum_percent" :value="__('Quorum (%)')" />
                        <x-text-input id="quorum_percent" name="quorum_percent" type="number" step="0.1" min="5" max="20" class="block mt-1 w-full" :value="old('quorum_percent', 10)" required />
                        <x-input-error :messages="$errors->get('quorum_percent')" class="mt-2" />
                    </div>

                    <x-primary-button>{{ __('Crea') }}</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
