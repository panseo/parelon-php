<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Unit') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <a href="{{ route('admin.units.create') }}" class="underline text-sm">{{ __('Nuova unit') }}</a>

                <table class="w-full mt-4 text-sm text-left">
                    <thead>
                        <tr>
                            <th class="pb-2">{{ __('Nome') }}</th>
                            <th class="pb-2">{{ __('Aree') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($units as $unit)
                            <tr class="border-t">
                                <td class="py-2">{{ $unit->name }}</td>
                                <td class="py-2">{{ $unit->areas_count }}</td>
                                <td class="py-2 text-right">
                                    <a href="{{ route('admin.units.show', $unit) }}" class="underline">{{ __('Apri') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
