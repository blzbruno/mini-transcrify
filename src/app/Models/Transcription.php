<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TranscriptionStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transcription extends Model
{
    /** @use HasFactory<\Database\Factories\TranscriptionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'original_filename', 'path', 'status',
        'duration_seconds', 'text', 'error',
    ];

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


