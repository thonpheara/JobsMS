<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupService
{
    /**
     * Primary storage disk used for listing, downloading, and restoring backups.
     */
    public function diskName(): string
    {
        $disks = config('backup.backup.destination.disks', ['backups']);

        return (string) ($disks[0] ?? 'backups');
    }

    /**
     * Subdirectory inside the backup disk where archives are stored.
     */
    public function backupDirectory(): string
    {
        return trim((string) config('backup.backup.name', 'JobMS'), '/');
    }

    /**
     * List all backup zip archives sorted newest-first with archive inspection metadata.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBackups(): array
    {
        $disk = Storage::disk($this->diskName());
        $directory = $this->backupDirectory();

        if (! $disk->exists($directory)) {
            return [];
        }

        $timezone = config('app.timezone', 'Asia/Phnom_Penh');
        $files = collect($disk->files($directory))
            ->filter(fn (string $path) => str_ends_with(strtolower($path), '.zip'))
            ->values();

        $backups = [];

        foreach ($files as $relativePath) {
            $fullPath = $disk->path($relativePath);
            $filename = basename($relativePath);
            $sizeBytes = (int) $disk->size($relativePath);
            $timestamp = (int) $disk->lastModified($relativePath);
            $createdAt = Carbon::createFromTimestamp($timestamp, $timezone);
            $inspection = $this->inspectArchive($fullPath);

            $backups[] = [
                'filename' => $filename,
                'relative_path' => $relativePath,
                'size_bytes' => $sizeBytes,
                'size_human' => $this->formatBytes($sizeBytes),
                'created_at' => $createdAt,
                'created_at_formatted' => $createdAt->format('M d, Y h:i A'),
                'age_human' => $createdAt->diffForHumans(),
                'type' => $inspection['type'],
                'has_database' => $inspection['has_database'],
                'has_files' => $inspection['has_files'],
                'has_resumes' => $inspection['has_resumes'],
                'file_count' => $inspection['file_count'],
                'db_dump_name' => $inspection['db_dump_name'],
            ];
        }

        usort($backups, fn (array $a, array $b) => $b['created_at']->getTimestamp() <=> $a['created_at']->getTimestamp());

        return $backups;
    }

    /**
     * Build dashboard KPI statistics from listed backups and configuration.
     *
     * @param  array<int, array<string, mixed>>  $backups
     * @return array<string, mixed>
     */
    public function getStats(array $backups): array
    {
        $totalBytes = array_sum(array_column($backups, 'size_bytes'));
        $latest = $backups[0] ?? null;

        $isHealthy = false;
        if ($latest !== null) {
            $isHealthy = $latest['created_at']->greaterThanOrEqualTo(now()->subDay());
        }

        return [
            'total_count' => count($backups),
            'total_size_bytes' => $totalBytes,
            'total_size_human' => $this->formatBytes($totalBytes),
            'latest_backup' => $latest,
            'is_healthy' => $isHealthy,
            'full_count' => count(array_filter($backups, fn (array $b) => $b['type'] === 'full')),
            'db_count' => count(array_filter($backups, fn (array $b) => $b['type'] === 'db')),
            'files_count' => count(array_filter($backups, fn (array $b) => $b['type'] === 'files')),
            'retention_days' => (int) config('backup.cleanup.default_strategy.keep_all_backups_for_days', 30),
            'disks' => config('backup.backup.destination.disks', ['backups']),
            'schedule_time' => '01:00 AM',
            'cleanup_time' => '01:30 AM',
            'timezone' => config('app.timezone', 'Asia/Phnom_Penh'),
        ];
    }

    /**
     * Check runtime dependencies for creating and restoring backups (WAMP/Windows aware).
     *
     * @return array<string, mixed>
     */
    public function getDiagnostics(): array
    {
        $connection = (string) config('database.default', 'mysql');
        $driver = (string) config("database.connections.{$connection}.driver", $connection);
        $mysqldumpPath = $this->findMysqlBinary('mysqldump');
        $mysqlPath = $this->findMysqlBinary('mysql');
        $diskRoot = Storage::disk($this->diskName())->path($this->backupDirectory());

        if (! is_dir($diskRoot)) {
            @mkdir($diskRoot, 0755, true);
        }

        return [
            'db_connection' => $connection,
            'db_driver' => $driver,
            'db_name' => (string) config("database.connections.{$connection}.database", ''),
            'zip_available' => class_exists(ZipArchive::class),
            'mysqldump_path' => $mysqldumpPath,
            'mysql_path' => $mysqlPath,
            'mysqldump_available' => $driver === 'sqlite' || $mysqldumpPath !== null,
            'mysql_client_available' => $driver === 'sqlite' || $mysqlPath !== null,
            'disk_name' => $this->diskName(),
            'disk_path' => $diskRoot,
            'disk_writable' => is_dir($diskRoot) && is_writable($diskRoot),
        ];
    }

    /**
     * Run a backup using Spatie Laravel Backup.
     *
     * @return array{mode: string, filename: ?string, output: string}
     */
    public function createBackup(string $mode = 'full'): array
    {
        if (! in_array($mode, ['full', 'db', 'files'], true)) {
            throw new RuntimeException('Invalid backup mode selected.');
        }

        @set_time_limit(300);
        $this->ensureWindowsProcessEnvironment();

        $beforeFiles = array_column($this->listBackups(), 'filename');

        $options = ['--disable-notifications' => true];
        if ($mode === 'db') {
            $options['--only-db'] = true;
        } elseif ($mode === 'files') {
            $options['--only-files'] = true;
        }

        $exitCode = Artisan::call('backup:run', $options);
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            throw new RuntimeException($output !== '' ? $output : 'Backup command exited with an error.');
        }

        $afterFiles = array_column($this->listBackups(), 'filename');
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));

        return [
            'mode' => $mode,
            'filename' => $newFiles[0] ?? ($afterFiles[0] ?? null),
            'output' => $output,
        ];
    }

    /**
     * Trigger Spatie backup retention cleanup.
     */
    public function cleanupOldBackups(): string
    {
        @set_time_limit(180);
        $this->ensureWindowsProcessEnvironment();

        $exitCode = Artisan::call('backup:clean', ['--disable-notifications' => true]);
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            throw new RuntimeException($output !== '' ? $output : 'Backup cleanup failed.');
        }

        return $output;
    }

    /**
     * Resolve and validate a backup archive path strictly inside the backup folder.
     *
     * @return array{disk: string, relativePath: string, fullPath: string, filename: string}
     */
    public function resolveSafeBackupPath(string $filename): array
    {
        $cleanName = basename($filename);
        if (
            $filename === ''
            || $cleanName !== $filename
            || str_contains($filename, '..')
            || ! str_ends_with(strtolower($cleanName), '.zip')
        ) {
            throw new RuntimeException('Invalid backup filename.');
        }

        $diskName = $this->diskName();
        $disk = Storage::disk($diskName);
        $relativePath = $this->backupDirectory() . '/' . $cleanName;

        if (! $disk->exists($relativePath)) {
            throw new RuntimeException('Backup archive not found.');
        }

        $baseReal = realpath($disk->path($this->backupDirectory()));
        $fileReal = realpath($disk->path($relativePath));

        if (! $baseReal || ! $fileReal || ! str_starts_with($fileReal, $baseReal) || ! is_file($fileReal)) {
            throw new RuntimeException('Backup archive path could not be verified.');
        }

        return [
            'disk' => $diskName,
            'relativePath' => $relativePath,
            'fullPath' => $fileReal,
            'filename' => $cleanName,
        ];
    }

    /**
     * Permanently delete a backup archive from the backup disk.
     */
    public function deleteBackup(string $filename): void
    {
        $resolved = $this->resolveSafeBackupPath($filename);
        Storage::disk($resolved['disk'])->delete($resolved['relativePath']);
    }

    /**
     * Restore database and/or uploaded storage files from a backup archive.
     *
     * @return array{db_restored: bool, files_restored: int, safety_backup: ?string}
     */
    public function restoreBackup(string $filename, string $scope = 'full'): array
    {
        if (! in_array($scope, ['full', 'db', 'files'], true)) {
            throw new RuntimeException('Invalid restore scope.');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required to restore backups.');
        }

        @set_time_limit(300);
        $this->ensureWindowsProcessEnvironment();

        $resolved = $this->resolveSafeBackupPath($filename);
        $zip = new ZipArchive;

        if ($zip->open($resolved['fullPath']) !== true) {
            throw new RuntimeException('Unable to open the selected backup archive.');
        }

        $restoreDb = in_array($scope, ['full', 'db'], true);
        $restoreFiles = in_array($scope, ['full', 'files'], true);
        $dbEntry = null;
        $fileEntries = [];

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if ($entryName === false || str_ends_with($entryName, '/')) {
                    continue;
                }

                $normalized = str_replace('\\', '/', $entryName);
                $this->assertSafeZipEntry($normalized);

                if ($restoreDb && $dbEntry === null && $this->isDatabaseDumpEntry($normalized)) {
                    $dbEntry = $normalized;
                    continue;
                }

                if ($restoreFiles && $this->isRestorableStorageEntry($normalized)) {
                    $fileEntries[] = $normalized;
                }
            }

            if ($restoreDb && $dbEntry === null && $scope === 'db') {
                throw new RuntimeException('This backup archive does not contain a database dump.');
            }

            if ($restoreFiles && $fileEntries === [] && $scope === 'files') {
                throw new RuntimeException('This backup archive does not contain restorable uploaded files.');
            }

            $safetyBackup = null;
            if ($restoreDb && $dbEntry !== null) {
                $safetyBackup = $this->createPreRestoreSafetyBackup();
                $this->restoreDatabaseEntry($zip, $dbEntry);
            }

            $filesRestored = 0;
            if ($restoreFiles && $fileEntries !== []) {
                $filesRestored = $this->restoreStorageEntries($zip, $fileEntries);
            }

            return [
                'db_restored' => $restoreDb && $dbEntry !== null,
                'files_restored' => $filesRestored,
                'safety_backup' => $safetyBackup,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Inspect archive contents without extracting to classify backup type.
     *
     * @return array{type: string, has_database: bool, has_files: bool, has_resumes: bool, file_count: int, db_dump_name: ?string}
     */
    protected function inspectArchive(string $fullPath): array
    {
        $result = [
            'type' => 'files',
            'has_database' => false,
            'has_files' => false,
            'has_resumes' => false,
            'file_count' => 0,
            'db_dump_name' => null,
        ];

        if (! class_exists(ZipArchive::class) || ! is_file($fullPath)) {
            return $result;
        }

        $zip = new ZipArchive;
        if ($zip->open($fullPath) !== true) {
            return $result;
        }

        try {
            $fileCount = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || str_ends_with($name, '/')) {
                    continue;
                }

                $normalized = str_replace('\\', '/', $name);
                $fileCount++;

                if ($this->isDatabaseDumpEntry($normalized)) {
                    $result['has_database'] = true;
                    $result['db_dump_name'] ??= basename($normalized);
                } else {
                    $result['has_files'] = true;
                    if (str_contains($normalized, 'storage/app/private/resumes/')) {
                        $result['has_resumes'] = true;
                    }
                }
            }

            $result['file_count'] = $fileCount;
            $result['type'] = match (true) {
                $result['has_database'] && $result['has_files'] => 'full',
                $result['has_database'] => 'db',
                default => 'files',
            };
        } finally {
            $zip->close();
        }

        return $result;
    }

    protected function isDatabaseDumpEntry(string $normalizedPath): bool
    {
        return str_starts_with($normalizedPath, 'db-dumps/')
            && (str_ends_with(strtolower($normalizedPath), '.sql') || str_ends_with(strtolower($normalizedPath), '.sqlite'));
    }

    protected function isRestorableStorageEntry(string $normalizedPath): bool
    {
        return str_starts_with($normalizedPath, 'storage/app/private/resumes/')
            || str_starts_with($normalizedPath, 'storage/app/public/');
    }

    protected function assertSafeZipEntry(string $normalizedPath): void
    {
        if (
            $normalizedPath === ''
            || str_starts_with($normalizedPath, '/')
            || preg_match('/^[a-zA-Z]:/', $normalizedPath) === 1
            || in_array('..', explode('/', $normalizedPath), true)
        ) {
            throw new RuntimeException("Unsafe path detected inside backup archive: {$normalizedPath}");
        }
    }

    protected function createPreRestoreSafetyBackup(): ?string
    {
        $connection = (string) config('database.default', 'mysql');
        $driver = (string) config("database.connections.{$connection}.driver", $connection);
        $database = (string) config("database.connections.{$connection}.database", '');

        if ($driver === 'sqlite' && $database === ':memory:') {
            return null;
        }

        try {
            $result = $this->createBackup('db');

            return $result['filename'];
        } catch (\Throwable) {
            return null;
        }
    }

    protected function restoreDatabaseEntry(ZipArchive $zip, string $entryName): void
    {
        $content = $zip->getFromName($entryName);
        if ($content === false) {
            throw new RuntimeException('Failed to read database dump from the backup archive.');
        }

        $connection = (string) config('database.default', 'mysql');
        $driver = (string) config("database.connections.{$connection}.driver", $connection);

        if ($driver === 'sqlite') {
            $this->restoreSqliteDump($connection, $entryName, $content);

            return;
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Web restore is not supported for database driver [{$driver}].");
        }

        $mysqlBinary = $this->findMysqlBinary('mysql');
        if ($mysqlBinary === null) {
            throw new RuntimeException('The MySQL client binary (mysql.exe) was not found. Configure DB_DUMP_BINARY_PATH in .env.');
        }

        $tempDir = storage_path('app/backup-temp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $tempSql = $tempDir . DIRECTORY_SEPARATOR . 'restore_' . uniqid('', true) . '.sql';
        file_put_contents($tempSql, $content);

        try {
            $config = config("database.connections.{$connection}");
            $args = [
                $mysqlBinary,
                '--host=' . ($config['host'] ?? '127.0.0.1'),
                '--port=' . (string) ($config['port'] ?? '3306'),
                '--user=' . ($config['username'] ?? 'root'),
                '--default-character-set=' . ($config['charset'] ?? 'utf8mb4'),
            ];

            if (! empty($config['dump']['skip_ssl'])) {
                $args[] = '--skip-ssl';
            }

            $args[] = (string) ($config['database'] ?? '');

            $env = $this->buildProcessEnvironment(
                ! empty($config['password']) ? ['MYSQL_PWD' => (string) $config['password']] : []
            );

            $handle = fopen($tempSql, 'rb');
            if ($handle === false) {
                throw new RuntimeException('Unable to stream temporary SQL dump for restore.');
            }

            try {
                $process = new Process($args, base_path(), $env, $handle, 300);
                $process->run();

                if (! $process->isSuccessful()) {
                    $error = trim($process->getErrorOutput() ?: $process->getOutput());
                    throw new RuntimeException('Database restore failed: ' . ($error !== '' ? $error : 'Unknown MySQL error.'));
                }
            } finally {
                fclose($handle);
            }
        } finally {
            if (is_file($tempSql)) {
                @unlink($tempSql);
            }
        }
    }

    protected function restoreSqliteDump(string $connection, string $entryName, string $content): void
    {
        $dbPath = (string) config("database.connections.{$connection}.database", '');

        if ($dbPath === ':memory:' || $dbPath === '') {
            if (str_ends_with(strtolower($entryName), '.sql')) {
                DB::connection($connection)->unprepared($content);

                return;
            }

            throw new RuntimeException('Cannot restore binary SQLite archive into an in-memory database.');
        }

        if (str_ends_with(strtolower($entryName), '.sql')) {
            DB::connection($connection)->unprepared($content);

            return;
        }

        DB::disconnect($connection);
        file_put_contents($dbPath, $content);
        DB::reconnect($connection);
    }

    /**
     * Restore private resumes and public storage assets safely without touching application code.
     *
     * @param  array<int, string>  $entries
     */
    protected function restoreStorageEntries(ZipArchive $zip, array $entries): int
    {
        $baseReal = realpath(base_path());
        if (! $baseReal) {
            throw new RuntimeException('Unable to resolve project base directory.');
        }

        $restored = 0;

        foreach ($entries as $entry) {
            $contents = $zip->getFromName($entry);
            if ($contents === false) {
                continue;
            }

            $targetPath = base_path(str_replace('/', DIRECTORY_SEPARATOR, $entry));
            $targetDir = dirname($targetPath);

            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $dirReal = realpath($targetDir);
            if (! $dirReal || ! str_starts_with($dirReal, $baseReal)) {
                throw new RuntimeException("Blocked unsafe restore destination for [{$entry}].");
            }

            file_put_contents($targetPath, $contents);
            $restored++;

            // Keep public/storage mirror synced for Windows environments without symlinks
            if (str_starts_with($entry, 'storage/app/public/')) {
                $relativePublic = substr($entry, strlen('storage/app/public/'));
                $publicMirror = public_path('storage/' . str_replace('/', DIRECTORY_SEPARATOR, $relativePublic));
                $publicMirrorDir = dirname($publicMirror);
                if (! is_dir($publicMirrorDir)) {
                    @mkdir($publicMirrorDir, 0755, true);
                }
                @file_put_contents($publicMirror, $contents);
            }
        }

        return $restored;
    }

    protected function ensureWindowsProcessEnvironment(): void
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return;
        }

        $systemRoot = $this->resolveWindowsSystemRoot();
        if ($systemRoot !== '') {
            $this->syncEnvVar('SystemRoot', $systemRoot);
            $this->syncEnvVar('SYSTEMROOT', $systemRoot);
            $this->syncEnvVar('WINDIR', $systemRoot);
            $this->syncEnvVar('windir', $systemRoot);

            $comSpec = $systemRoot . '\\System32\\cmd.exe';
            if (is_file($comSpec)) {
                $this->syncEnvVar('ComSpec', $comSpec);
            }
        }

        $tempDir = sys_get_temp_dir();
        if ($tempDir === '' || ! is_writable($tempDir)) {
            $tempDir = storage_path('app/backup-temp');
            if (! is_dir($tempDir)) {
                @mkdir($tempDir, 0755, true);
            }
        }
        if ($tempDir !== '') {
            $this->syncEnvVar('TEMP', $tempDir);
            $this->syncEnvVar('TMP', $tempDir);
        }

        foreach (['PATH', 'Path'] as $pathKey) {
            $pathVal = getenv($pathKey);
            if (is_string($pathVal) && $pathVal !== '') {
                $this->syncEnvVar($pathKey, $pathVal);
            }
        }
    }

    protected function resolveWindowsSystemRoot(): string
    {
        $candidates = [
            getenv('SystemRoot') ?: null,
            getenv('SYSTEMROOT') ?: null,
            getenv('WINDIR') ?: null,
            getenv('windir') ?: null,
            $_SERVER['SystemRoot'] ?? null,
            $_SERVER['SYSTEMROOT'] ?? null,
            $_ENV['SystemRoot'] ?? null,
            $_ENV['SYSTEMROOT'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_dir($candidate)) {
                return $candidate;
            }
        }

        $driveWindows = substr(PHP_BINARY, 0, 2) . '\\Windows';
        foreach (['C:\\Windows', $driveWindows, 'C:\\WINNT'] as $fallback) {
            if (is_dir($fallback)) {
                return $fallback;
            }
        }

        return '';
    }

    protected function syncEnvVar(string $key, string $fallbackValue): void
    {
        $current = getenv($key);
        $resolved = ($current !== false && $current !== '') ? $current : $fallbackValue;

        if ($current === false || $current === '') {
            putenv("{$key}={$resolved}");
        }

        if (! isset($_ENV[$key]) || $_ENV[$key] === '' || $_ENV[$key] === false) {
            $_ENV[$key] = $resolved;
        }

        if (! isset($_SERVER[$key]) || $_SERVER[$key] === '' || $_SERVER[$key] === false) {
            $_SERVER[$key] = $resolved;
        }
    }

    /**
     * Build environment array for child processes while preserving Windows Winsock variables.
     *
     * @param  array<string, string>  $overrides
     * @return ?array<string, string>
     */
    protected function buildProcessEnvironment(array $overrides = []): ?array
    {
        if ($overrides === []) {
            return null;
        }

        $env = [];
        foreach (['SystemRoot', 'SYSTEMROOT', 'WINDIR', 'windir', 'ComSpec', 'TEMP', 'TMP', 'PATH', 'Path'] as $key) {
            $value = getenv($key);
            if (is_string($value) && $value !== '') {
                $env[$key] = $value;
            }
        }

        return array_merge($env, $overrides);
    }

    protected function findMysqlBinary(string $binary): ?string
    {
        $extension = DIRECTORY_SEPARATOR === '\\' ? '.exe' : '';
        $connection = (string) config('database.default', 'mysql');
        $configuredDir = (string) config("database.connections.{$connection}.dump.dump_binary_path", '');

        if ($configuredDir !== '') {
            $candidate = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configuredDir), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR . $binary . $extension;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $pathEnv = (string) getenv('PATH');
        foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
            if ($dir === '') {
                continue;
            }
            $candidate = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $binary . $extension;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        if (DIRECTORY_SEPARATOR === '\\') {
            $patterns = [
                'C:\\wamp64\\bin\\mysql\\*\\bin\\' . $binary . '.exe',
                'C:\\wamp\\bin\\mysql\\*\\bin\\' . $binary . '.exe',
                'C:\\xampp\\mysql\\bin\\' . $binary . '.exe',
                'C:\\laragon\\bin\\mysql\\*\\bin\\' . $binary . '.exe',
            ];
            foreach ($patterns as $pattern) {
                $matches = glob($pattern);
                if ($matches !== false && $matches !== []) {
                    return $matches[0];
                }
            }
        }

        return null;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        return round($bytes / (1024 ** $power), 2) . ' ' . $units[$power];
    }
}
