<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Migraciones pendientes</x-slot>
        <x-slot name="description">En Hostinger no hay SSH: ejecutá las migraciones desde acá. Nunca se corren solas en el deploy.</x-slot>

        @if (count($this->pending) === 0)
            <p class="text-sm text-gray-500">No hay migraciones pendientes. La base está al día.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Migración</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->pending as $row)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4 font-mono text-xs">{{ $row['name'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Historial (últimas 50)</x-slot>

        @if (count($this->history) === 0)
            <p class="text-sm text-gray-500">No hay historial disponible.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Batch</th>
                            <th class="py-2 pr-4 font-medium">Migración</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->history as $row)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4">{{ $row['batch'] }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $row['migration'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
