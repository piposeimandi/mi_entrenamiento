<?php

namespace App\Console\Commands;

use App\Models\DeployVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

class RecordDeploy extends Command
{
    protected $signature = 'deploy:record
        {--note= : Nota legible del deploy (qué cambió)}
        {--branch= : Rama desplegada (si se omite se detecta desde git)}
        {--env= : Entorno (por defecto APP_ENV)}';

    protected $description = 'Registra la versión desplegada (commit, rama y nota) para verla en el panel y auditar deploys.';

    public function handle(): int
    {
        $note = $this->option('note');
        $branch = $this->option('branch') ?: $this->detectBranch();
        $commit = $this->detectCommit();
        $environment = $this->option('env') ?: (string) config('app.env', 'production');

        DeployVersion::query()->create([
            'commit_hash' => $commit,
            'branch' => $branch,
            'note' => $note,
            'environment' => $environment,
            'recorded_by' => $this->recordedBy(),
        ]);

        $this->info('Deploy registrado: '.substr((string) $commit, 0, 8).' ('.($branch ?? 'sin rama').')');

        return self::SUCCESS;
    }

    private function detectCommit(): ?string
    {
        $result = Process::path(base_path())->run(['git', 'rev-parse', 'HEAD']);

        if (! $result->successful()) {
            return null;
        }

        $hash = trim($result->output());

        return $hash !== '' ? $hash : null;
    }

    private function detectBranch(): ?string
    {
        $result = Process::path(base_path())->run(['git', 'rev-parse', '--abbrev-ref', 'HEAD']);

        if (! $result->successful()) {
            return null;
        }

        $branch = trim($result->output());

        if ($branch === '' || $branch === 'HEAD') {
            return null;
        }

        return $branch;
    }

    private function recordedBy(): string
    {
        $user = trim((string) get_current_user());
        $host = function_exists('gethostname') ? (string) gethostname() : 'unknown-host';

        return $user !== '' ? $user.'@'.$host : $host;
    }
}
