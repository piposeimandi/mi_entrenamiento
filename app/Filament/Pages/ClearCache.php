<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;

class ClearCache extends Page
{
    protected string $view = 'filament.pages.clear-cache';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrash;

    protected static ?string $navigationLabel = 'Caché';

    protected static ?string $title = 'Limpiar caché';

    protected static ?int $navigationSort = 91;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clear')
                ->label('Limpiar toda la caché')
                ->icon(Heroicon::OutlinedTrash)
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Ejecuta optimize:clear (config, rutas, vistas y caché de app). Útil después de un deploy o cambio de settings.')
                ->action(function (): void {
                    try {
                        Artisan::call('optimize:clear');
                        $output = trim(Artisan::output());

                        Notification::make()
                            ->title('Caché limpiada')
                            ->body($output !== '' ? $output : 'Listo.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al limpiar caché')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
