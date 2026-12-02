<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded asset in the media library.
 *
 * The file lives on a Laravel disk; this row holds the metadata. Public URLs
 * are resolved through MediaUrl so older public-root assets and newer public
 * disk uploads both keep working.
 */
class Media extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'path',
        'disk',
        'mime',
        'size',
        'width',
        'height',
        'alt',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeImages(Builder $query): Builder
    {
        return $query->where('mime', 'like', 'image/%');
    }

    public function url(bool $absolute = true): ?string
    {
        return MediaUrl::url($this->path, $absolute);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->size);

        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0).' KB';
        }

        return $bytes.' B';
    }

    public function dimensions(): ?string
    {
        if ($this->width && $this->height) {
            return $this->width.' × '.$this->height;
        }

        return null;
    }
}
