<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    use Publishable;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    /** Isi dari editor selalu dibersihkan dari HTML berbahaya sebelum disimpan. */
    protected function body(): Attribute
    {
        return Attribute::make(set: fn (?string $value): string => HtmlSanitizer::clean($value));
    }
}
