<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Cerca') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('search.index') }}">
                    <x-text-input name="q" class="block w-full" :value="$query" placeholder="{{ __('Cerca tra le issue...') }}" />
                </form>
            </div>

            @if ($query !== '')
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <ul class="divide-y">
                        @forelse ($issues as $issue)
                            <li class="py-3">
                                <a href="{{ route('issues.show', $issue) }}" class="font-medium underline">{{ $issue->title }}</a>
                                <p class="text-sm text-gray-500">{{ $issue->area->name }}
                                    @foreach ($issue->tags as $tag)
                                        &middot; <span class="text-gray-400">#{{ $tag->name }}</span>
                                    @endforeach
                                </p>
                            </li>
                        @empty
                            <li class="py-3 text-gray-500">{{ __('Nessun risultato.') }}</li>
                        @endforelse
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
