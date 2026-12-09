<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

// ファイル名を作り直し、画像として確認できたファイルだけを記事別に保存します。
class ArticleImageUpload
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(
        private readonly string $publicDirectory,
        private readonly string $lockDirectory,
    ) {}

    /** @return array{src: string, alt: string, width: int, height: int} */
    public function store(?UploadedFile $file, string $alt, int $articleId, array $referencedBodies = []): array
    {
        if (! $file || ! $file->isValid()) {
            throw new \InvalidArgumentException('画像を選び直してください。アップロード上限を超えている可能性があります。');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new \InvalidArgumentException('画像は2MB以内にしてください。');
        }
        if (! mb_check_encoding($alt, 'UTF-8') || mb_strlen($alt, 'UTF-8') > 255) {
            throw new \InvalidArgumentException('画像の説明は255文字以内で入力してください。');
        }
        $size = @getimagesize($file->getPathname());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
        if (! $size || ! isset(self::TYPES[$mime]) || $size['mime'] !== $mime) {
            throw new \InvalidArgumentException('JPEG・PNG・WebP形式の画像を選んでください。');
        }
        if ($size[0] < 1 || $size[1] < 1 || max($size[0], $size[1]) > 8000 || $size[0] * $size[1] > 20_000_000) {
            throw new \InvalidArgumentException('画像は長辺8000px以内、2000万画素以内にしてください。');
        }

        return $this->withLock($articleId, function () use ($file, $alt, $articleId, $referencedBodies, $size, $mime): array {
            $used = [];
            $paths = glob($this->publicDirectory.'/uploads/'.$articleId.'-*') ?: [];
            foreach ($referencedBodies as $body) {
                // DBが共通でも画像が別環境にだけある場合、その番号を再利用しない。
                array_push($paths, ...$this->pathsIn($body));
            }
            foreach ($paths as $path) {
                if (preg_match('~^'.$articleId.'-([1-9][0-9]*)\.~', basename($path), $match)) {
                    $used[(int) $match[1]] = true;
                }
            }
            $number = 1;
            while (isset($used[$number])) {
                $number++;
            }
            $name = $articleId.'-'.$number.'.'.self::TYPES[$mime];
            $saved = $file->move($this->publicDirectory.'/uploads', $name);
            chmod($saved->getPathname(), 0644);

            return ['src' => '/uploads/'.$name, 'alt' => trim($alt), 'width' => $size[0], 'height' => $size[1]];
        });
    }

    /** 本文に含まれるアップロード画像。 */
    public function pathsIn(string $body): array
    {
        $body = rawurldecode(html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        preg_match_all('~/uploads/[1-9][0-9]*-[1-9][0-9]*\.(?:jpe?g|png|webp)(?=[\s"\'<>?#),]|$)~', $body, $matches);

        return array_values(array_unique($matches[0]));
    }

    /** 編集画面を開いた時点の画像を控え、未保存で離れたときの画像も次の保存で片付ける。 */
    public function pathsForArticle(int $articleId): array
    {
        $paths = [];
        foreach (glob($this->publicDirectory.'/uploads/'.$articleId.'-*') ?: [] as $file) {
            array_push($paths, ...$this->pathsIn(substr($file, strlen($this->publicDirectory))));
        }

        return array_values(array_unique($paths));
    }

    /** DBへの保存が完了した後だけ呼ぶ。ほかの記事が参照する画像は消しません。 */
    public function removeUnused(array $candidates, int $articleId, callable $loadBodies): bool
    {
        return $this->withLock($articleId, function () use ($candidates, $articleId, $loadBodies): bool {
            $referenced = [];
            foreach ($loadBodies() as $body) {
                foreach ($this->pathsIn($body) as $path) {
                    $referenced[$path] = true;
                }
            }
            $root = realpath($this->publicDirectory.'/uploads');
            if ($root === false) {
                return true;
            }
            $removed = true;
            foreach (array_unique($candidates) as $src) {
                // 編集中の記事が所有するファイルだけ。共通の /images は対象外。
                if (! preg_match('~^/uploads/'.$articleId.'-[1-9][0-9]*\.(?:jpe?g|png|webp)$~D', $src) || isset($referenced[$src])) {
                    continue;
                }
                $file = $this->publicDirectory.$src;
                $path = realpath($file);
                if ($path === false) {
                    continue;
                }
                if (! str_starts_with($path, $root.DIRECTORY_SEPARATOR) || is_link($file) || ! is_file($path) || ! @unlink($path)) {
                    $removed = false;
                }
            }

            return $removed;
        });
    }

    private function withLock(int $articleId, callable $operation): mixed
    {
        if ($articleId < 1) {
            throw new \InvalidArgumentException('記事IDを確認してください。');
        }
        if (! is_dir($this->lockDirectory) && ! @mkdir($this->lockDirectory, 0775, true) && ! is_dir($this->lockDirectory)) {
            throw new FileException('画像の保存準備ができませんでした。');
        }
        $lock = @fopen($this->lockDirectory.'/'.$articleId.'.lock', 'c');
        if ($lock === false) {
            throw new FileException('画像の保存準備ができませんでした。');
        }
        try {
            // 同時アップロード・削除でも、同じ番号の画像を上書きしない。
            if (! flock($lock, LOCK_EX)) {
                throw new FileException('画像の保存準備ができませんでした。');
            }

            return $operation();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
