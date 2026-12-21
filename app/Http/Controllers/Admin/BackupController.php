<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService,
    ) {}

    /**
     * Display the System Backup & Recovery console.
     */
    public function index(): View
    {
        $backups = $this->backupService->listBackups();
        $stats = $this->backupService->getStats($backups);
        $diagnostics = $this->backupService->getDiagnostics();

        return view('Admin.backups.index', compact('backups', 'stats', 'diagnostics'));
    }

    /**
     * Trigger a manual Full, Database-only, or Files-only backup.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:full,db,files'],
        ]);

        try {
            $result = $this->backupService->createBackup($validated['mode']);

            $label = match ($validated['mode']) {
                'db' => 'Database backup',
                'files' => 'Files backup',
                default => 'Full system backup',
            };

            $suffix = $result['filename'] ? " ({$result['filename']})" : '';

            return redirect()->route('admin.backups.index')
                ->with('success', "{$label} completed successfully{$suffix}.");
        } catch (Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Backup failed: ' . $e->getMessage());
        }
    }

    /**
     * Download a backup archive securely.
     */
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string', 'max:255'],
        ]);

        try {
            $resolved = $this->backupService->resolveSafeBackupPath($validated['file']);

            return response()->download($resolved['fullPath'], $resolved['filename'], [
                'Content-Type' => 'application/zip',
            ]);
        } catch (Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Restore database and/or uploaded storage files from a backup archive.
     */
    public function restore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'in:full,db,files'],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Please enter your administrator password to confirm restore.',
            'current_password.current_password' => 'The administrator password you entered is incorrect.',
        ]);

        try {
            $summary = $this->backupService->restoreBackup($validated['file'], $validated['scope']);

            $parts = [];
            if ($summary['db_restored']) {
                $parts[] = 'database restored';
            }
            if ($summary['files_restored'] > 0) {
                $parts[] = "{$summary['files_restored']} storage file(s) restored";
            }
            if ($parts === []) {
                $parts[] = 'restore completed';
            }

            $safetyNote = $summary['safety_backup']
                ? " Pre-restore safety snapshot saved as {$summary['safety_backup']}."
                : '';

            return redirect()->route('admin.backups.index')
                ->with('success', 'Restore completed (' . implode(', ', $parts) . ').' . $safetyNote);
        } catch (Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    /**
     * Run retention cleanup manually (enforces 30-day retention policy).
     */
    public function cleanup(): RedirectResponse
    {
        try {
            $this->backupService->cleanupOldBackups();

            return redirect()->route('admin.backups.index')
                ->with('success', 'Backup retention cleanup completed according to the 30-day policy.');
        } catch (Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', 'Cleanup failed: ' . $e->getMessage());
        }
    }

    /**
     * Permanently delete a backup archive.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->backupService->deleteBackup($validated['file']);

            return redirect()->route('admin.backups.index')
                ->with('success', "Backup archive [{$validated['file']}] deleted.");
        } catch (Throwable $e) {
            return redirect()->route('admin.backups.index')
                ->with('error', $e->getMessage());
        }
    }
}
