<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Tareas registradas en el scheduler</x-slot>
        <x-slot name="description">Estas son las tareas que Laravel ejecuta cuando corre <code>php artisan schedule:run</code> (cron cada minuto en Hostinger).</x-slot>

        @if (count($this->events) === 0)
            <p class="text-sm text-gray-500">No se pudo leer el scheduler o no hay tareas registradas.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Comando</th>
                            <th class="py-2 pr-4 font-medium">Expresión</th>
                            <th class="py-2 pr-4 font-medium">Próxima corrida</th>
                            <th class="py-2 pr-4 font-medium">Sin solaparse</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->events as $event)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4 font-mono text-xs">{{ $event['command'] ?? '—' }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $event['expression'] ?? '—' }}</td>
                                <td class="py-2 pr-4">{{ $event['next_due_date'] ?? '—' }}</td>
                                <td class="py-2 pr-4">{{ !empty($event['without_overlapping']) ? 'Sí' : 'No' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Últimos deploys registrados</x-slot>
        <x-slot name="description">Se registran desde <code>deploy:record</code> (el sync automático también lo hace).</x-slot>

        @if (count($this->deploys) === 0)
            <p class="text-sm text-gray-500">Todavía no hay deploys registrados.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Fecha</th>
                            <th class="py-2 pr-4 font-medium">Commit</th>
                            <th class="py-2 pr-4 font-medium">Rama</th>
                            <th class="py-2 pr-4 font-medium">Nota</th>
                            <th class="py-2 pr-4 font-medium">Por</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->deploys as $row)
                            <tr class="border-b last:border-0">
                                <td class="py-2 pr-4 whitespace-nowrap">{{ $row['at'] ?? '—' }}</td>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $row['commit'] }}</td>
                                <td class="py-2 pr-4">{{ $row['branch'] }}</td>
                                <td class="py-2 pr-4">{{ $row['note'] }}</td>
                                <td class="py-2 pr-4 text-xs">{{ $row['by'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
