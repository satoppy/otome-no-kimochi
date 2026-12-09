<?php

// サイト全体の設定。記事・ラベル・タグのデータはDBで管理します。
return [
    'title' => '乙女のキモチ',
    'tagline' => 'ときめきも、本音も。自分の恋は、自分で選ぶ。',
    'description' => 'ときめきも、欲ばりな本音も。大人の女性のための恋愛メディア。',
    'domain' => env('SITE_DOMAIN', 'https://otome.satoppy.com'),
    'preview' => (bool) env('SITE_PREVIEW', true),
    'page_size' => 12,
];
