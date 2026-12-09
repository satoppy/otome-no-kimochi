<?php

use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArticleController::class, 'home'])->name('home');
Route::get('/articles/', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/search/', [ArticleController::class, 'search'])->name('search');
Route::get('/articles/{slug}/', [ArticleController::class, 'show'])->where('slug', '[a-z][a-z0-9]*(?:-[a-z0-9]+)*')->name('articles.show');
Route::match(['get', 'post'], '/admin/login/', [AuthController::class, 'login'])->name('login');
Route::middleware(['auth', 'account'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.articles', request()->query()));
    Route::post('/logout/', [AuthController::class, 'logout'])->name('logout');
    Route::match(['get', 'post'], '/articles/', [AdminArticleController::class, 'index'])->name('articles');
    Route::match(['get', 'post'], '/articles/{no}/edit/', [AdminArticleController::class, 'edit'])->whereNumber('no')->name('articles.edit');
    Route::post('/articles/{no}/delete/', [AdminArticleController::class, 'delete'])->whereNumber('no')->name('articles.delete');
    Route::post('/articles/{no}/images/', [AdminArticleController::class, 'upload'])->whereNumber('no')->name('articles.upload');
    Route::middleware('account:admin')->group(function () {
        Route::match(['get', 'post'], '/users/', [UserController::class, 'index'])->name('users');
        Route::post('/users/{no}/delete/', [UserController::class, 'delete'])->whereNumber('no')->name('users.delete');
    });
});
