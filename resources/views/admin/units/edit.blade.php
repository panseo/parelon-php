<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Modifica unit') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.units.update', $unit) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="name" :value="__('Nome')" />
                        <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name', $unit->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="description" :value="__('Descrizione')" />
                        <textarea id="description" name="description" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('description', $unit->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <x-primary-button>{{ __('Salva') }}</x-primary-button>
                </form>

                <form method="POST" action="{{ route('admin.units.destroy', $unit) }}" class="mt-6" onsubmit="return confirm('{{ __('Confermi l\'eliminazione?') }}')">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>{{ __('Elimina unit') }}</x-danger-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
