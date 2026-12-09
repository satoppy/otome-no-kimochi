<?php

namespace Tests;

use App\Services\ArticleImageUpload;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected string $testPublic;

    protected function setUp(): void
    {
        parent::setUp();
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Tests require an in-memory database.');
        }
        Artisan::call('migrate', ['--force' => true]);
        $this->testPublic = storage_path('framework/testing/'.bin2hex(random_bytes(8)));
        File::makeDirectory($this->testPublic.'/images', 0775, true);
        File::copy(public_path('images/commute.webp'), $this->testPublic.'/images/commute.webp');
        $this->app->usePublicPath($this->testPublic);
        $this->app->bind(ArticleImageUpload::class, fn () => new ArticleImageUpload($this->testPublic, $this->testPublic.'/locks'));
    }

    protected function tearDown(): void
    {
        if (isset($this->testPublic) && str_starts_with($this->testPublic, storage_path('framework/testing').DIRECTORY_SEPARATOR) || isset($this->testPublic) && str_starts_with($this->testPublic, storage_path('framework/testing').'/')) {
            File::deleteDirectory($this->testPublic);
        }
        parent::tearDown();
    }
}
