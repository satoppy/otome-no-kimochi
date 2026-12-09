<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

Artisan::command('site:check', function () {
    try {
        DB::connection()->getPdo();
        foreach (['articles' => ['no', 'title', 'slug', 'labels', 'tags', 'body', 'top', 'pick', 'author', 'publish_at'],
            'users' => ['no', 'id', 'password', 'name', 'role'],
            'migrations' => ['id', 'migration', 'batch']] as $table => $columns) {
            if (! Schema::hasColumns($table, $columns)) {
                throw new RuntimeException('必要な列がありません。');
            }
        }
        $this->info('DB接続と必要なテーブル・カラムを確認しました（読み取りのみ）。');
    } catch (Throwable) {
        $this->error('DBに接続できないか、テーブル構成が一致していません。.envとSSHトンネルを確認してください。');

        return 1;
    }
})->purpose('DB接続とテーブル構成を読み取りだけで確認');

Artisan::command('site:admin {id}', function () {
    if (! preg_match('/^[a-z0-9][a-z0-9_.-]{2,15}$/D', $this->argument('id'))) {
        $this->error('IDは英小文字・数字で始まる3〜16文字です。');

        return 1;
    }
    if (User::exists()) {
        $this->error('既存のユーザがあります。ユーザ一覧から管理してください。');

        return 1;
    }
    $name = $this->ask('表示名');
    $password = $this->secret('パスワード（12〜64文字）');
    if (! is_string($name) || ! is_string($password) || trim($name) === '' || mb_strlen($name) > 32
        || ! mb_check_encoding([$name, $password], 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/u', $name.$password)
        || mb_strlen($password) < 12 || mb_strlen($password) > 64) {
        $this->error('表示名またはパスワードの入力条件を確認してください。');

        return 1;
    }
    if (! $this->confirm('最初の管理者をこのDBに作成しますか？')) {
        return 1;
    }
    User::create(['id' => $this->argument('id'), 'name' => trim($name), 'password' => Hash::make($password), 'role' => 1]);
    $this->info('管理者を作成しました。');
})->purpose('空のDBに最初の管理者を対話式で作成');
