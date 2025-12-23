<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Translation extends Model
{
    /** @use HasFactory<\Database\Factories\TranslationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'source_language',
        'target_language',
        'original_text',
        'translated_text',
        'original_audio_path',
        'translated_audio_path',
        'processing_time',
    ];

    protected function casts(): array
    {
        return [
            'processing_time' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
