<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    protected $primaryKey = 'no';

    public $timestamps = false;

    protected $guarded = ['no'];

    protected $attributes = ['title' => '', 'slug' => null, 'labels' => '[]', 'tags' => '[]', 'body' => '', 'top' => 0, 'pick' => 0, 'publish_at' => null];

    protected function casts(): array
    {
        return ['top' => 'boolean', 'pick' => 'boolean', 'author' => 'integer', 'publish_at' => 'immutable_datetime'];
    }

    protected function labels(): Attribute
    {
        return $this->keywords();
    }

    protected function tags(): Attribute
    {
        return $this->keywords();
    }

    private function keywords(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => json_decode($value, true, 512, JSON_THROW_ON_ERROR),
            set: fn (array $value) => self::encodeKeywords($value),
        );
    }

    public static function encodeKeywords(array $words): string
    {
        return json_encode(array_values($words), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function writer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author', 'no');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('publish_at', '<=', now())->whereNotNull('slug')->where('slug', '<>', '');
    }

    public function scopeNewest(Builder $query): void
    {
        $query->orderByDesc('publish_at')->orderByDesc('no');
    }
}
