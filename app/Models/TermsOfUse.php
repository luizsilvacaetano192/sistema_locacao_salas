<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class TermsOfUse extends Model
{
    use HasUuids;

    protected $table = 'terms_of_use';

    protected $fillable = [
        'title',
        'version',
        'file_path',
        'original_file_name',
        'file_hash',
        'is_active',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(TermAcceptance::class, 'term_id');
    }

    public function getDownloadUrlAttribute(): string
    {
        return route('terms.download', $this);
    }

    public function getViewUrlAttribute(): string
    {
        return route('terms.view', $this);
    }

    public function deleteStoredFile(): void
    {
        if ($this->file_path !== '') {
            Storage::disk('local')->delete($this->file_path);
        }
    }

    public static function active(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->latest('published_at')
            ->first();
    }
}
