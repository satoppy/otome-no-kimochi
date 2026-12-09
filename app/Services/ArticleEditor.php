<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Article;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

// フォームの入力確認と、確認済みの内容をモデルへ反映する処理です。
class ArticleEditor
{
    private const TEXT_FIELDS = [
        'title', 'body',
    ];

    public function __construct(
        private readonly ArticleContent $content,
        private readonly string $publicDirectory,
    ) {}

    public function values(Article $article): array
    {
        return [
            'title' => $article->title,
            'body' => $article->body,
        ];
    }

    public function read(InputBag $input): array
    {
        if (array_diff(array_keys($input->all()), [...self::TEXT_FIELDS, '_token', 'revision', 'uploaded_images'])) {
            throw new BadRequestHttpException('記事の編集画面を再読み込みしてから保存してください。');
        }
        foreach ($input->all('uploaded_images') as $path) {
            if (! is_string($path)) {
                throw new BadRequestHttpException('画像の情報を正しく読み取れません。');
            }
        }
        $values = [];
        foreach (self::TEXT_FIELDS as $key) {
            $values[$key] = trim($input->getString($key));
        }

        return $values;
    }

    public function revision(Article $article): string
    {
        return hash('sha256', serialize([
            $article->no, ($article->slug ?? ''), $this->values($article), $article->author,
            $article->publish_at?->format('c'), $article->labels,
            $article->pick, $article->top, $article->tags,
        ]));
    }

    public function validate(array $values, Article $article, bool $forPublication = false): array
    {
        $errors = [];
        foreach (self::TEXT_FIELDS as $key) {
            if (! mb_check_encoding($values[$key], 'UTF-8')) {
                $errors[$key] = '文字を正しく読み取れません。入力し直してください。';
            }
        }
        if ($errors) {
            return $errors;
        }
        $publish = $forPublication || ! ($article->publish_at === null);
        if ($publish && ($article->slug ?? '') === '') {
            $errors['slug'] = '公開・予約する場合は、先に「記事一覧」でスラッグを入力してください。';
        }
        if (($titleError = self::validateTitle($values['title'], $publish)) !== null) {
            $errors['title'] = $titleError;
        }
        if (strlen($values['body']) > ArticleContent::MAX_LENGTH) {
            $errors['body'] = '本文は200KB以内で入力してください。';
        } elseif ($publish) {
            $content = $this->content->format($values['body']);
            $html = $content['html'];
            $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (! preg_match('/\S/u', $text) && ! preg_match('/<img\b[^>]*\bsrc=/', $html)) {
                $errors['body'] = '公開する場合は、本文を入力してください。';
            }
            $src = $content['image']['src'] ?? '';
            $localImage = preg_match('~^/(?:images|uploads)/[a-zA-Z0-9/_-]+\.(?:jpe?g|png|webp)$~D', $src);
            $path = $localImage ? realpath($this->publicDirectory.$src) : false;
            $root = realpath($this->publicDirectory);
            if (! $path || ! $root || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR) || ! is_file($path)) {
                $errors['image'] = '公開する場合は、本文に画像を挿入してください。先頭の画像はこのサイトに保存された画像を使ってください。';
            }
        }

        return $errors;
    }

    public static function validateTitle(string $title, bool $publish): ?string
    {
        if (($publish && ! preg_match('/\S/u', $title)) || mb_strlen($title, 'UTF-8') > 128) {
            return 'タイトルを'.($publish ? '1〜' : '').'128文字以内で入力してください。';
        }

        return null;
    }

    public function apply(Article $article, array $values): void
    {
        $article->title = $values['title'];
        $article->body = $values['body'];
    }

    public static function parsePublicationDate(string $value): ?\DateTimeImmutable
    {
        if (! preg_match('/^[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value) || $value > '9999-12-31T00:00') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new \DateTimeZone('Asia/Tokyo'));

        return $date && $date->format('Y-m-d\TH:i') === $value ? $date : null;
    }
}
