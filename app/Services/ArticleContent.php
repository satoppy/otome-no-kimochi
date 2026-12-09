<?php

declare(strict_types=1);

namespace App\Services;

use Masterminds\HTML5;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

// 本文HTMLを表示用に整え、h2の見出しから目次を作ります。DBの本文は変更しません。
class ArticleContent
{
    public const MAX_LENGTH = 200_000;

    /** @return array{html: string, excerpt: string, headings: list<array{id: string, title: string}>, image: ?array{src: string, alt: string}} */
    public function format(string $body, int $excerptLength = 120): array
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowMediaSchemes(['http', 'https'])
            ->blockElement('h1')
            ->dropAttribute('name', '*')
            ->withMaxInputLength(self::MAX_LENGTH);
        $safeHtml = (new HtmlSanitizer($config))->sanitize($body);
        if ($safeHtml === '') {
            return ['html' => '', 'excerpt' => '', 'headings' => [], 'image' => null];
        }
        // トップ・一覧の抜粋と検索エンジン・SNS向けの説明を、本文の先頭から作ります。
        $text = html_entity_decode(preg_replace('/<[^>]*>/', ' ', $safeHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        $excerpt = mb_substr($text, 0, $excerptLength, 'UTF-8').(mb_strlen($text, 'UTF-8') > $excerptLength ? '…' : '');
        $parser = new HTML5(['disable_html_ns' => true]);
        $fragment = $parser->loadHTMLFragment($safeHtml);
        $document = $fragment->ownerDocument;
        $root = $document->appendChild($document->createElement('div'));
        $root->appendChild($fragment);
        $xpath = new \DOMXPath($document);
        $headings = [];
        $anchors = [];
        $image = null;
        // アップロード順ではなく、表示できる本文画像の先頭をアイキャッチにします。
        foreach ($xpath->query('.//img[@src]', $root) as $element) {
            if (trim($element->getAttribute('src')) === '') {
                continue;
            }
            if ($image === null) {
                $image = ['src' => $element->getAttribute('src'), 'alt' => $element->getAttribute('alt')];
            } else {
                $element->setAttribute('loading', 'lazy');
            }
        }

        // 本文のIDをサイト共通部分と重複しない名前にし、本文内のリンクも合わせます。
        foreach ($xpath->query('.//*[@id] | .//h2', $root) as $index => $element) {
            $originalId = $element->getAttribute('id');
            $id = 'article-section-'.($index + 1);
            if ($originalId !== '' && ! isset($anchors[$originalId])) {
                $anchors[$originalId] = $id;
            }
            $element->setAttribute('id', $id);
            if ($element->tagName === 'h2') {
                $headings[] = ['id' => $id, 'title' => trim($element->textContent)];
            }
        }
        foreach ($xpath->query('.//a[@href]', $root) as $link) {
            $href = $link->getAttribute('href');
            $target = str_starts_with($href, '#') ? rawurldecode(substr($href, 1)) : '';
            if (isset($anchors[$target])) {
                $link->setAttribute('href', '#'.$anchors[$target]);
            }
        }

        // 表示用の囲み要素は加えず、本文部分だけを返します。
        while ($root->firstChild) {
            $fragment->appendChild($root->firstChild);
        }

        return ['html' => $parser->saveHTML($fragment), 'excerpt' => $excerpt, 'headings' => $headings, 'image' => $image];
    }
}
