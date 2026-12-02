<?php

namespace App\Models;

use App\Enums\TranscriptionStatus;
use Database\Factories\TranscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transcription extends Model
{
    /** @use HasFactory<TranscriptionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'original_filename', 'path', 'status',
        'duration_seconds', 'text', 'error',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => TranscriptionStatus::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
