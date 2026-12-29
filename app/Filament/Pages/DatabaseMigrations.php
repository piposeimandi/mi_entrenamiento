<?php

namespace App\Filament\Pages;

use App\Models\DeployVersion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseMigrations extends Page
{
    protected string $view = 'filament.pages.database-migrations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static ?string $navigationLabel = 'Migraciones';

    protected static ?string $title = 'Migraciones de base de datos';

    protected static ?int $navigationSort = 90;

    /** @var array<int, array<string, mixed>> */
    public array $pending = [];

    /** @var array<int, array<string, mixed>> */
    public array $history = [];

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $this->pending = $this->pendingMigrations();
        $this->history = $this->migrationHistory();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runMigrations')
                ->label('Ejecutar migraciones pendientes')
                ->icon(Heroicon::OutlinedPlay)
                ->color('primary')
                ->requiresConfirmation()
                ->modalDescription('Esto ejecuta php artisan migrate --force. En Hostinger no hay SSH: este botón es la forma segura de aplicar cambios de base de datos.')
                ->visible(fn (): bool => count($this->pending) > 0)
                ->action(function (): void {
                    try {
                        Artisan::call('migrate', ['--force' => true]);
                        $output = trim(Artisan::output());

                        DeployVersion::query()->create([
                            'commit_hash' => $this->detectCommit(),
                            'branch' => $this->detectBranch(),
                            'note' => 'Migraciones ejecutadas desde panel por '.(auth()->user()?->email ?? 'admin'),
                            'environment' => (string) config('app.env', 'production'),
                            'recorded_by' => (auth()->user()?->email ?? 'admin').'@panel',
                        ]);

                        $this->refreshData();

                        Notification::make()
                            ->title('Migraciones ejecutadas')
                            ->body($output !== '' ? $output : 'No había migraciones pendientes.')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al ejecutar migraciones')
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
    private function pendingMigrations(): array
    {
        try {
            $ran = Schema::hasTable('migrations')
                ? DB::table('migrations')->pluck('migration')->all()
                : [];

            $files = collect(glob(database_path('migrations/*.php')) ?: [])
                ->map(fn (string $path): string => pathinfo($path, PATHINFO_FILENAME))
                ->sort()
                ->values();

            return $files
                ->reject(fn (string $name): bool => in_array($name, $ran, true))
                ->map(fn (string $name): array => ['name' => $name])
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function migrationHistory(): array
    {
        try {
            if (! Schema::hasTable('migrations')) {
                return [];
            }

            return DB::table('migrations')
                ->orderByDesc('batch')
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(fn ($row): array => [
                    'id' => $row->id,
                    'migration' => $row->migration,
                    'batch' => $row->batch,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function detectCommit(): ?string
    {
        $hash = @file_get_contents(base_path('.git/refs/heads/'.(config('app.deploy_branch') ?: 'hostinger')));
        $hash = is_string($hash) ? trim($hash) : null;

        return $hash !== '' ? $hash : null;
    }

    private function detectBranch(): ?string
    {
        return 'hostinger';
    }
}
