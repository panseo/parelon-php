<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Notifiche') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <ul class="divide-y">
                    @forelse ($notifications as $notification)
                        <li class="py-3 flex justify-between items-center {{ $notification->read_at ? 'text-gray-400' : '' }}">
                            <span>{{ __($notification->type) }} &middot; {{ $notification->created_at->diffForHumans() }}</span>
                            @unless ($notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <button class="underline text-sm">{{ __('Segna come letta') }}</button>
                                </form>
                            @endunless
                        </li>
                    @empty
                        <li class="py-3 text-gray-500">{{ __('Nessuna notifica.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
