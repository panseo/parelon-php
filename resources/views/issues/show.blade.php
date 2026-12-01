<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $issue->title }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500">
                    {{ __('Area') }}: {{ $issue->area->name }}
                    &middot; {{ __('Fase') }}: <span class="font-medium">{{ $issue->phase }}</span>
                    &middot; {{ __('Stato') }}: {{ $issue->state }}
                    @if ($issue->phase_deadline_at)
                        &middot; {{ __('Scadenza') }}: {{ $issue->phase_deadline_at->format('d/m/Y H:i') }}
                    @endif
                </p>
                <p class="mt-4">{{ $issue->description }}</p>

                <div class="mt-3 flex flex-wrap gap-2 items-center">
                    @foreach ($issue->tags as $tag)
                        <form method="POST" action="{{ route('tags.destroy', [$issue, $tag]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-sm text-gray-500 underline">#{{ $tag->name }}</button>
                        </form>
                    @endforeach
                    <form method="POST" action="{{ route('tags.store', $issue) }}" class="flex gap-1">
                        @csrf
                        <x-text-input name="name" class="text-sm" placeholder="{{ __('tag') }}" />
                        <button class="text-sm underline">{{ __('+') }}</button>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium mb-2">{{ __('Commissione tecnica') }}</h3>

                @forelse ($issue->committeePanels as $panel)
                    @if ($panel->opinion)
                        <p class="text-sm">{{ $panel->opinion->body }}</p>
                    @else
                        <p class="text-sm text-gray-500">{{ __('Pannello sorteggiato, parere in preparazione.') }}</p>
                        @if ($panel->members->contains(auth()->id()))
                            <form method="POST" action="{{ route('committee-opinions.store', $panel) }}" class="flex gap-2 mt-2">
                                @csrf
                                <x-text-input name="body" placeholder="{{ __('Pubblica il parere (rischi e benefici)') }}" class="flex-1 text-sm" />
                                <button class="underline text-sm">{{ __('Pubblica') }}</button>
                            </form>
                        @endif
                    @endif
                @empty
                    <form method="POST" action="{{ route('committee-requests.store', $issue) }}">
                        @csrf
                        <button class="underline text-sm">{{ __('Richiedi una commissione tecnica') }}</button>
                    </form>
                @endforelse
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-medium">{{ __('Initiative') }}</h3>
                    <a href="#new-initiative" class="underline text-sm">{{ __('Proponi una initiative') }}</a>
                </div>

                <ul class="divide-y">
                    @foreach ($issue->initiatives as $initiative)
                        <li class="py-3">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="font-medium">{{ $initiative->title }}</p>
                                    <p class="text-sm text-gray-500">{{ __('di') }} {{ $initiative->author->name }} {{ $initiative->author->surname }} &middot; {{ $initiative->supporters->count() }} {{ __('sostenitori') }}</p>
                                </div>

                                @if (in_array($issue->phase, [\App\Models\Issue::PHASE_ADMISSION, \App\Models\Issue::PHASE_DISCUSSION]))
                                    <form method="POST" action="{{ route('initiatives.support', [$issue, $initiative]) }}">
                                        @csrf
                                        <button class="underline text-sm">{{ __('Sostieni') }}</button>
                                    </form>
                                @endif

                                @if ($issue->isOpenForVoting())
                                    <form method="POST" action="{{ route('votes.store', $issue) }}">
                                        @csrf
                                        <input type="hidden" name="initiative_id" value="{{ $initiative->id }}">
                                        <button class="underline text-sm">{{ __('Vota') }}</button>
                                    </form>
                                @endif
                            </div>

                            @if (in_array($issue->phase, [\App\Models\Issue::PHASE_ADMISSION, \App\Models\Issue::PHASE_DISCUSSION]))
                                <div class="mt-3 ml-4 border-l pl-4 space-y-2">
                                    @foreach ($initiative->amendments as $amendment)
                                        <div class="text-sm">
                                            <p>{{ $amendment->body }}</p>
                                            <p class="text-gray-500">
                                                {{ __('sostegno medio') }}: {{ number_format($amendment->supporters->avg('pivot.level') ?? 0, 1) }}/5
                                                @if ($amendment->isDecided())
                                                    &middot; {{ $amendment->accepted ? __('accettato') : __('rifiutato') }}
                                                @elseif ($initiative->author_id === auth()->id())
                                                    &middot;
                                                    <form method="POST" action="{{ route('amendments.decide', $amendment) }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="accepted" value="1">
                                                        <button class="underline">{{ __('accetta') }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('amendments.decide', $amendment) }}" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="accepted" value="0">
                                                        <button class="underline">{{ __('rifiuta') }}</button>
                                                    </form>
                                                @endif
                                            </p>
                                        </div>
                                    @endforeach

                                    <form method="POST" action="{{ route('amendments.store', $initiative) }}" class="flex gap-2">
                                        @csrf
                                        <x-text-input name="body" placeholder="{{ __('Proponi un emendamento') }}" class="flex-1 text-sm" />
                                        <button class="underline text-sm">{{ __('Invia') }}</button>
                                    </form>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if (in_array($issue->phase, [\App\Models\Issue::PHASE_ADMISSION, \App\Models\Issue::PHASE_DISCUSSION]))
                    <form id="new-initiative" method="POST" action="{{ route('initiatives.store', $issue) }}" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="title" :value="__('Titolo della initiative')" />
                            <x-text-input id="title" name="title" class="block mt-1 w-full" :value="old('title')" required />
                            <x-input-error :messages="$errors->get('title')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="body" :value="__('Testo')" />
                            <textarea id="body" name="body" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('body') }}</textarea>
                            <x-input-error :messages="$errors->get('body')" class="mt-2" />
                        </div>
                        <x-primary-button>{{ __('Proponi') }}</x-primary-button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
