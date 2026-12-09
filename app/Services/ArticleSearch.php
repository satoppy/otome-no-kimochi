<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Article;

// 公開記事を検索し、タイトルに一致する記事を優先します。
class ArticleSearch
{
    /** @param list<Article> $articles
     * @return list<Article>
     */
    public function find(array $articles, string $query): array
    {
        $query = $this->normalize($query);
        if ($query === '') {
            return [];
        }
        $words = explode(' ', $query);
        $results = [];

        foreach ($articles as $order => $article) {
            $title = $this->normalize($article->title);
            $keywords = $this->normalize(implode(' ', [...$article->labels, ...$article->tags]));
            // HTMLタグや属性を除き、本文に表示される文字を対象にします。
            $body = $this->normalize(html_entity_decode(strip_tags($article->body), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $score = 0;

            foreach ($words as $word) {
                if (str_contains($title, $word)) {
                    $score += 5;
                } elseif (str_contains($keywords, $word)) {
                    $score += 3;
                } elseif (str_contains($body, $word)) {
                    $score += 1;
                } else {
                    continue 2; // すべてのキーワードに一致する記事だけを残します。
                }
            }
            $results[] = ['article' => $article, 'score' => $score, 'order' => $order];
        }

        // 同点なら、Repositoryから取得した新しい順を保ちます。
        usort($results, static fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['order'] <=> $b['order']));

        return array_column($results, 'article');
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(mb_convert_kana($value, 'asKV', 'UTF-8'), 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
