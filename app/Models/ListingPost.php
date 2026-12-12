<?php

namespace App\Models;

use Database\Factories\ListingPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A service media activity post (image, video or article) that an SME or PRO Premium member publishes under their listing. */
class ListingPost extends Model
{
    /** @use HasFactory<ListingPostFactory> */
    use HasFactory;

    /** YouTube videos and Shorts, and Instagram reels and posts. The id is the first capture group. */
    public const YOUTUBE_PATTERN = '~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?v=|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&/#]\S*)?$~';

    public const INSTAGRAM_PATTERN = '~^https://(?:www\.)?instagram\.com/(?:reel|p)/([A-Za-z0-9_-]+)(?:[?/#]\S*)?$~';

    /** What a member can post, as on the original site: an image, a video (reels too) or an article. */
    public const TYPES = ['image' => 'Image', 'video' => 'Video', 'article' => 'Article'];

    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    /** @return BelongsTo<Ad, $this> */
    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    /** Approved posts whose listing is live and is an SME or PRO Premium listing. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereHas('ad', fn (Builder $ad) => $ad->where('status', 'published')->whereIn('type', Ad::POSTING_TYPES));
    }

    /** Posts a visitor can watch full screen: images and videos. Articles are read on the listing page. */
    public function scopeWatchable(Builder $query): Builder
    {
        return $query->whereIn('type', ['image', 'video']);
    }

    /** The title, or the start of the text for posts made before titles existed. */
    public function headline(): string
    {
        return $this->title ?: str($this->body)->limit(150)->toString();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? 'Post';
    }

    public function hasVideo(): bool
    {
        return $this->embedUrl() !== null;
    }

    public function youtubeId(): ?string
    {
        return preg_match(self::YOUTUBE_PATTERN, (string) $this->video_url, $match) ? $match[1] : null;
    }

    /** Shorts and reels are tall, so they get a 9:16 frame. */
    public function isVertical(): bool
    {
        return str_contains((string) $this->video_url, '/shorts/') || preg_match(self::INSTAGRAM_PATTERN, (string) $this->video_url) === 1;
    }

    /** Address for the embedded player. Built from the id only, never from the raw link. */
    public function embedUrl(): ?string
    {
        if ($id = $this->youtubeId()) {
            return "https://www.youtube-nocookie.com/embed/{$id}";
        }

        return preg_match(self::INSTAGRAM_PATTERN, (string) $this->video_url, $match) ? "https://www.instagram.com/reel/{$match[1]}/embed" : null;
    }

    /** The photo, or the YouTube thumbnail when there is no photo. */
    public function coverUrl(): ?string
    {
        if ($this->image) {
            return str_starts_with($this->image, 'images/') ? asset($this->image) : asset('storage/'.$this->image);
        }

        return ($id = $this->youtubeId()) ? "https://i.ytimg.com/vi/{$id}/hqdefault.jpg" : null;
    }

    /** Only uploads are removed. The demo artwork under public/images stays. */
    public function deleteImage(): void
    {
        if ($this->image && str_starts_with($this->image, 'posts/')) {
            Storage::disk('public')->delete($this->image);
        }
    }
}
