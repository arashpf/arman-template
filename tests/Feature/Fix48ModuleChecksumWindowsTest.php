<?php
namespace Tests\Feature;

use App\Services\Modules\ModuleLoader;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * fix48: on Windows, installToQuarantine crashed in treeChecksum()
 * with "hash_file(...modules-quarantine/critical-mod\src\Bad.php):
 * Failed to open stream: Invalid argument" (256 passed / 1 failed on
 * the user's machine; Linux was green). Mixed '/' + '\' separators
 * and a transiently locked file must not crash checksum computation:
 * it normalizes paths, retries, and returns null (fail-closed at
 * activation/load) instead of throwing.
 */
class Fix48ModuleChecksumWindowsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/fix48-checksum-test');
        File::deleteDirectory($this->dir);
        File::ensureDirectoryExists($this->dir.'/src');
        File::put($this->dir.'/manifest.json', '{"slug":"critical-mod"}');
        File::put($this->dir.'/src/Bad.php', "<?php eval(\$_GET['x']);");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_checksum_is_same_for_mixed_separator_paths(): void
    {
        $plain = ModuleLoader::treeChecksum($this->dir);
        $this->assertNotNull($plain);
        $this->assertSame(64, strlen($plain));

        // The exact shape from the Windows failure: forward slashes in
        // the tail under a backslash storage path, plus a trailing
        // slash. On Linux the backslash form is not a valid path, so
        // only assert it where the OS understands both separators.
        $mixed = rtrim($this->dir, '/\\').'/src/..'.DIRECTORY_SEPARATOR;
        $this->assertSame($plain, ModuleLoader::treeChecksum($mixed));
        if (DIRECTORY_SEPARATOR === '\\') {
            $windowsMixed = str_replace('/', '\\', $this->dir).'/';
            $this->assertSame($plain, ModuleLoader::treeChecksum($windowsMixed));
        }
    }

    public function test_checksum_changes_with_content_and_missing_dir_is_null(): void
    {
        $before = ModuleLoader::treeChecksum($this->dir);
        File::put($this->dir.'/src/Bad.php', '<?php echo 1;');
        $this->assertNotSame($before, ModuleLoader::treeChecksum($this->dir));
        $this->assertNull(ModuleLoader::treeChecksum($this->dir.'/does-not-exist'));
    }

    public function test_unreadable_file_returns_null_instead_of_crashing(): void
    {
        $file = $this->dir.'/src/Bad.php';
        @chmod($file, 0000);
        try {
            if (is_readable($file)) {
                // Root / Windows ACLs ignore chmod; nothing to simulate.
                $this->markTestSkipped('chmod 0000 does not block reads here.');
            }
            $this->assertNull(ModuleLoader::treeChecksum($this->dir));
        } finally {
            @chmod($file, 0644);
        }
    }
}
