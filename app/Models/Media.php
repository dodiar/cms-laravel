<?php

namespace App\Models;

use App\Models\Concerns\HasOwnerVisibilityScope;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, HasOwnerVisibilityScope, SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'media';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'uploaded_by',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * Get the user who uploaded this media item.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the posts using this media as their cover image.
     *
     * @return HasMany<Post, $this>
     */
    public function coverPosts(): HasMany
    {
        return $this->hasMany(Post::class, 'cover_media_id');
    }

    protected static function ownerColumn(): string
    {
        return 'uploaded_by';
    }

    /**
     * Resolve an accessible URL for the media item based on its storage disk.
     */
    public function publicUrl(): string
    {
        $visibility = config("filesystems.disks.{$this->disk}.visibility");
        $driver = config("filesystems.disks.{$this->disk}.driver");

        if ($visibility === 'public' || $driver === 's3') {
            return Storage::disk($this->disk)->url($this->path);
        }

        return route('api.v1.media.file', ['id' => $this->id]);
    }
}
