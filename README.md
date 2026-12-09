# 乙女のキモチ

大人の女性向けの恋愛メディアと、記事を編集する管理画面です。

## 主な機能

- 記事一覧・検索・予約公開・目次・関連記事
- 記事編集、画像アップロード、管理者・ライターのユーザ管理
- PC・スマートフォンに対応した表示

## 使用技術

Laravel 13 / Blade / Eloquent / PHP 8.3以上 / MySQL・MariaDB

PHPはArgon2id対応が必要です。パスワードはハッシュ化して保存します。

CSS・JavaScriptは直接配信し、Node.jsでのビルドは不要です。

## セットアップ

`composer install` 後、`.env.example` を `.env` にコピーし、DB接続情報を設定します。新規導入時は次を実行します。

```sh
php artisan key:generate
php artisan migrate
php artisan serve
```

空のDBに最初の管理者を作る場合は、`php artisan site:admin ログインID` を実行します。

テストは `php artisan test` で実行できます（`pdo_sqlite` が必要です）。
