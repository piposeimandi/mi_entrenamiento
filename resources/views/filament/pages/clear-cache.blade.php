<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Caché de la aplicación</x-slot>
        <x-slot name="description">En Hostinger no hay SSH. Usá este botón si después de un cambio algo quedó "pegado" (config, rutas o vistas viejas).</x-slot>

        <p class="text-sm text-gray-500">
            El botón ejecuta <code>php artisan optimize:clear</code>. No borra datos de usuarios ni la base.
        </p>
    </x-filament::section>
</x-filament-panels::page>
