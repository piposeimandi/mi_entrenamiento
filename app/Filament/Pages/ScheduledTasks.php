<?php

namespace App\Filament\Pages;

use App\Models\DeployVersion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;

class ScheduledTasks extends Page
{
    protected string $view = 'filament.pages.scheduled-tasks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Tareas programadas';

    protected static ?string $title = 'Tareas programadas';

    protected static ?int $navigationSort = 92;

    /** @var array<int, array<string, mixed>> */
    public array $events = [];

    /** @var array<int, array<string, mixed>> */
    public array $deploys = [];

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->events = $this->scheduleEvents();
        $this->deploys = $this->recentDeploys();
    }

    protected function getHeaderActions(): array
    {
        $options = [];
        foreach ($this->knownTasks() as $command => $meta) {
            $options[$command] = $meta['label'].' ('.$command.')';
        }

        return [
            Action::make('runTask')
                ->label('Ejecutar tarea manualmente')
                ->icon(Heroicon::OutlinedPlay)
                ->color('primary')
                ->form([
                    Select::make('command')
                        ->label('Tarea')
                        ->options($options)
                        ->required()
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $command = (string) ($data['command'] ?? '');
                    $known = $this->knownTasks();

                    if (! isset($known[$command])) {
                        Notification::make()->title('Comando no permitido')->danger()->send();

                        return;
                    }

                    try {
                        $exitCode = Artisan::call($command);
                        $output = trim(Artisan::output());

                        Notification::make()
                            ->title($exitCode === 0 ? 'Tarea ejecutada' : 'La tarea terminó con errores')
                            ->body($output !== '' ? mb_strimwidth($output, 0, 800, '…') : 'Sin salida.')
                            ->{($exitCode === 0 ? 'success' : 'danger')}()
                            ->send();

                        $this->refreshData();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al ejecutar la tarea')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('refresh')
                ->label('Actualizar')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(fn () => $this->refreshData()),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function scheduleEvents(): array
    {
        try {
            Artisan::call('schedule:list', ['--json' => true]);
            $decoded = json_decode(trim(Artisan::output()), true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentDeploys(): array
    {
        try {
            return DeployVersion::query()
                ->latest('id')
                ->limit(15)
                ->get()
                ->map(fn (DeployVersion $v): array => [
                    'id' => $v->id,
                    'commit' => $v->commit_hash ? substr($v->commit_hash, 0, 8) : '—',
                    'branch' => $v->branch ?? '—',
                    'note' => $v->note ?? '',
                    'env' => $v->environment,
                    'by' => $v->recorded_by ?? '—',
                    'at' => $v->created_at?->format('d/m/Y H:i'),
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    public function knownTasks(): array
    {
        return [
            'push:send-scheduled' => [
                'label' => 'Enviar recordatorios programados',
                'description' => 'Revisa horarios y envía push/email a los usuarios que correspondan (se ejecuta sola cada minuto).',
            ],
            'deploy:record' => [
                'label' => 'Registrar deploy',
                'description' => 'Guarda el commit actual como versión desplegada (el sync automático ya lo hace).',
            ],
        ];
    }
}
