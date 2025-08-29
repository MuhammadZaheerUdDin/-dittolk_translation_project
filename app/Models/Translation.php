<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Translation extends Model
{
    /** @use HasFactory<\Database\Factories\TranslationFactory> */
    use HasFactory;
    protected $fillable = [
        'key',
        'locale',
        'content',
        'meta',
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tags::class, 'tag_translations', 'translation_id', 'tag_id');
    }



}
