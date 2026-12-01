<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $unit->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-gray-600">{{ $unit->description }}</p>
                <a href="{{ route('admin.units.edit', $unit) }}" class="underline text-sm mt-2 inline-block">{{ __('Modifica') }}</a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-medium">{{ __('Aree') }}</h3>
                    <a href="{{ route('admin.areas.create', $unit) }}" class="underline text-sm">{{ __('Nuova area') }}</a>
                </div>

                <ul class="divide-y">
                    @forelse ($unit->areas as $area)
                        <li class="py-2 flex justify-between">
                            <span>{{ $area->name }} <span class="text-gray-400 text-sm">(quorum {{ $area->quorum_percent }}%)</span></span>
                            <a href="{{ route('admin.areas.show', $area) }}" class="underline text-sm">{{ __('Apri') }}</a>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">{{ __('Nessuna area.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
