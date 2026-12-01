<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $area->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-gray-600">{{ $area->description }}</p>
                <p class="text-sm text-gray-500 mt-1">{{ __('Unit') }}: {{ $area->unit->name }} &middot; {{ __('Quorum') }}: {{ $area->quorum_percent }}%</p>
                <a href="{{ route('admin.areas.edit', $area) }}" class="underline text-sm mt-2 inline-block">{{ __('Modifica') }}</a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium mb-4">{{ __('Membri') }}</h3>

                <form method="POST" action="{{ route('admin.areas.members.add', $area) }}" class="flex gap-2 mb-4">
                    @csrf
                    <x-text-input name="email" type="email" placeholder="{{ __('Email del membro') }}" class="flex-1" required />
                    <x-primary-button>{{ __('Aggiungi') }}</x-primary-button>
                </form>
                @error('email')
                    <p class="text-sm text-red-600 mb-4">{{ $message }}</p>
                @enderror

                <ul class="divide-y">
                    @forelse ($area->members as $member)
                        <li class="py-2 flex justify-between items-center">
                            <span>{{ $member->name }} {{ $member->surname }} <span class="text-gray-400 text-sm">{{ $member->email }}</span></span>
                            <form method="POST" action="{{ route('admin.areas.members.remove', [$area, $member]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="underline text-sm text-red-600">{{ __('Rimuovi') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">{{ __('Nessun membro.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
