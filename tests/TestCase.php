<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->guardAgainstProductionDatabase();
        $this->forceLocalTestStorage();
    }

    /**
     * RefreshDatabase runs migrate:fresh, which drops every table. The project
     * ships DATABASE_URL in .env pointing at the live Neon database, and that
     * URL wins over the DB_CONNECTION/DB_DATABASE values phpunit.xml sets, so
     * a plain `php artisan test` would otherwise wipe production data.
     *
     * Refuse to run unless the connected database is clearly a test database.
     */
    private function guardAgainstProductionDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $url = (string) config("database.connections.{$connection}.url");

        if ($url !== '') {
            $path = parse_url($url, PHP_URL_PATH);
            $database = is_string($path) ? ltrim($path, '/') : $database;
        }

        $looksLikeTest = str_contains(strtolower($database), 'test');

        if ($looksLikeTest) {
            return;
        }

        throw new RuntimeException(
            'Refusing to run tests against "'.$database.'": the database name does not contain "test". '
            .'RefreshDatabase would drop every table. Point DB_DATABASE/DATABASE_URL at a dedicated '
            .'test database (for example undangan_digital_test) before running the suite.'
        );
    }

    /**
     * Uploads in tests must never reach the production Cloudinary account.
     * MediaStorageService prefers Cloudinary whenever CLOUDINARY_URL is set,
     * regardless of FILESYSTEM_DISK, so the disk config is cleared here and
     * every upload is redirected to a fake local disk.
     */
    private function forceLocalTestStorage(): void
    {
        config([
            'filesystems.default' => 'public',
            'filesystems.disks.cloudinary.url' => null,
            'filesystems.disks.cloudinary.key' => null,
            'filesystems.disks.cloudinary.secret' => null,
            'filesystems.disks.cloudinary.cloud' => null,
        ]);

        Storage::fake('public');
    }
}
