<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminBackupTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $student;
    protected User $company;
    protected string $tempBackupRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempBackupRoot = storage_path('framework/testing/backups_' . uniqid('', true));
        @mkdir($this->tempBackupRoot . '/JobMS', 0755, true);

        Config::set('filesystems.disks.backups', [
            'driver' => 'local',
            'root' => $this->tempBackupRoot,
            'throw' => false,
            'report' => false,
        ]);
        Config::set('backup.backup.name', 'JobMS');
        Config::set('backup.backup.destination.disks', ['backups']);
        Config::set('backup.monitor_backups.0.name', 'JobMS');
        Config::set('backup.monitor_backups.0.disks', ['backups']);

        Storage::forgetDisk('backups');

        $this->admin = User::create([
            'name' => 'Backup Admin',
            'email' => 'backup-admin@example.com',
            'password' => bcrypt('admin-secret-123'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->student = User::create([
            'name' => 'Student User',
            'email' => 'student-backup@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'status' => 'active',
        ]);

        $this->company = User::create([
            'name' => 'Company User',
            'email' => 'company-backup@example.com',
            'password' => bcrypt('password123'),
            'role' => 'company',
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->tempBackupRoot);
        parent::tearDown();
    }

    public function test_only_admin_can_access_backup_routes(): void
    {
        $this->get(route('admin.backups.index'))->assertRedirect(route('login'));

        $this->actingAs($this->student)->get(route('admin.backups.index'))->assertRedirect(route('student.dashboard'));
        $this->actingAs($this->company)->get(route('admin.backups.index'))->assertRedirect(route('company.dashboard'));
        $this->actingAs($this->student)->post(route('admin.backups.store'), ['mode' => 'full'])->assertRedirect(route('student.dashboard'));
        $this->actingAs($this->company)->post(route('admin.backups.restore'), [
            'file' => 'test.zip',
            'scope' => 'full',
            'current_password' => 'password123',
        ])->assertRedirect(route('company.dashboard'));
    }

    public function test_admin_can_view_backup_console_and_listed_archives(): void
    {
        $this->createSampleZip('JobMS/2026-12-18-01-00-00.zip', [
            'db-dumps/mysql-intern_db.sql' => "-- SQL dump\nSELECT 1;",
            'storage/app/private/resumes/1/cv.pdf' => '%PDF-1.4 fake resume',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.backups.index'));

        $response->assertOk()
            ->assertSee('System Backup & Recovery')
            ->assertSee('2026-12-18-01-00-00.zip')
            ->assertSee('Full Backup')
            ->assertSee('01:00 AM');
    }

    public function test_admin_can_download_and_delete_backup_safely(): void
    {
        $filename = '2026-12-18-01-00-00.zip';
        $this->createSampleZip('JobMS/' . $filename, [
            'db-dumps/mysql-intern_db.sql' => 'SELECT 1;',
        ]);

        $download = $this->actingAs($this->admin)
            ->get(route('admin.backups.download', ['file' => $filename]));

        $download->assertOk();
        $this->assertStringContainsString($filename, (string) $download->headers->get('content-disposition'));

        // Path traversal must be rejected
        $this->actingAs($this->admin)
            ->get(route('admin.backups.download', ['file' => '../../.env']))
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('error');

        // Delete valid archive
        $this->actingAs($this->admin)
            ->delete(route('admin.backups.destroy'), ['file' => $filename])
            ->assertRedirect(route('admin.backups.index'))
            ->assertSessionHas('success');

        $this->assertFalse(Storage::disk('backups')->exists('JobMS/' . $filename));
    }

    public function test_restore_requires_valid_admin_password_and_restores_storage_files(): void
    {
        $filename = '2026-12-18-02-00-00.zip';
        $resumeRelative = 'storage/app/private/resumes/999999/test-restore-cv.pdf';
        $resumeFull = base_path($resumeRelative);
        $markerContent = 'RESTORED-CV-CONTENT-' . uniqid('', true);

        $this->createSampleZip('JobMS/' . $filename, [
            $resumeRelative => $markerContent,
        ]);

        // Wrong password should fail validation
        $this->actingAs($this->admin)
            ->post(route('admin.backups.restore'), [
                'file' => $filename,
                'scope' => 'files',
                'current_password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('current_password');

        try {
            // Correct password restores the private resume file
            $this->actingAs($this->admin)
                ->post(route('admin.backups.restore'), [
                    'file' => $filename,
                    'scope' => 'files',
                    'current_password' => 'admin-secret-123',
                ])
                ->assertRedirect(route('admin.backups.index'))
                ->assertSessionHas('success');

            $this->assertFileExists($resumeFull);
            $this->assertSame($markerContent, file_get_contents($resumeFull));
        } finally {
            @unlink($resumeFull);
            @rmdir(dirname($resumeFull));
        }
    }

    public function test_restore_blocks_zip_slip_entries(): void
    {
        $filename = 'malicious.zip';
        $this->createSampleZip('JobMS/' . $filename, [
            '../../evil.php' => '<?php echo "pwned";',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unsafe path detected');

        app(BackupService::class)->restoreBackup($filename, 'files');
    }

    /**
     * @param  array<string, string>  $entries
     */
    protected function createSampleZip(string $relativePath, array $entries): void
    {
        $fullPath = $this->tempBackupRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        @mkdir(dirname($fullPath), 0755, true);

        $zip = new ZipArchive;
        $zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
    }

    protected function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
