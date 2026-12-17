<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'app:backup-database {--keep=7 : Nombre de sauvegardes a conserver}';

    protected $description = 'Sauvegarde la base de donnees dans storage/backups';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Seule la connexion MySQL est supportee pour cette commande.');
            return self::FAILURE;
        }

        $backupDir = storage_path('backups');
        File::ensureDirectoryExists($backupDir);

        $filename = sprintf(
            '%s_%s.sql',
            $config['database'] ?? 'database',
            now()->format('Ymd_His')
        );
        $filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        $command = [
            'mysqldump',
            '--user=' . ($config['username'] ?? ''),
            '--host=' . ($config['host'] ?? '127.0.0.1'),
            '--port=' . ($config['port'] ?? '3306'),
            '--single-transaction',
            '--routines',
            '--triggers',
            $config['database'] ?? '',
        ];

        $process = new Process($command);
        $process->setTimeout(300);
        if (!empty($config['password'])) {
            $process->setEnv(['MYSQL_PWD' => $config['password']]);
        }

        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Echec de la sauvegarde: ' . $process->getErrorOutput());
            return self::FAILURE;
        }

        File::put($filepath, $process->getOutput());
        $this->info('Sauvegarde creee: ' . $filepath);

        $this->pruneOldBackups($backupDir, (int) $this->option('keep'));

        return self::SUCCESS;
    }

    private function pruneOldBackups(string $backupDir, int $keep): void
    {
        if ($keep < 1) {
            return;
        }

        $files = collect(File::files($backupDir))
            ->filter(fn($file) => str_ends_with($file->getFilename(), '.sql'))
            ->sortByDesc(fn($file) => $file->getMTime())
            ->values();

        $files->slice($keep)->each(function ($file) {
            File::delete($file->getPathname());
            $this->line('Ancienne sauvegarde supprimee: ' . $file->getFilename());
        });
    }
}
