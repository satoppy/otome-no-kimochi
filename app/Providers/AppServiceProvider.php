<?php

namespace App\Providers;

use App\Services\ArticleContent;
use App\Services\ArticleEditor;
use App\Services\ArticleImageUpload;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ArticleEditor::class, fn ($app) => new ArticleEditor($app->make(ArticleContent::class), public_path()));
        $this->app->singleton(ArticleImageUpload::class, fn () => new ArticleImageUpload(public_path(), storage_path('app/image-locks')));
    }

    public function boot(): void
    {
        View::share('site', config('site'));
    }
}
