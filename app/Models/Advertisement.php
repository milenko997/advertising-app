<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Advertisement extends Model
{
    use HasFactory;
    use SoftDeletes;

    const EXPIRY_DAYS = 60;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'price',
        'payload',
        'availability',
        'image',
        'phone',
        'location',
        'category_id',
    ];

    protected $casts = [
        'expires_at'          => 'datetime',
        'deleted_by_admin'    => 'boolean',
        'pinned_at'           => 'datetime',
        'pinned_category_at'  => 'datetime',
        'is_pinned'           => 'boolean',
        'is_pinned_category'  => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Advertisement $ad) {
            $ad->expires_at ??= now()->addDays(self::EXPIRY_DAYS);
        });

        static::restoring(function (Advertisement $ad) {
            $ad->deleted_by_admin   = false;
            $ad->is_pinned          = false;
            $ad->is_pinned_category = false;
            $ad->pinned_at          = null;
            $ad->pinned_category_at = null;
        });

        static::deleting(function (Advertisement $ad) {
            // Clean up favorites for all users who saved this ad
            $userIds = Favorite::where('advertisement_id', $ad->id)->pluck('user_id');
            if ($userIds->isNotEmpty()) {
                Favorite::where('advertisement_id', $ad->id)->delete();
                foreach ($userIds as $uid) {
                    Cache::forget('favorite_ids_' . $uid);
                    Cache::forget('saved_ads_count_' . $uid);
                }
            }

            if ($ad->isForceDeleting()) {
                $imageService = app(\App\Services\ImageService::class);
                foreach ($ad->images as $img) {
                    $imageService->delete($img->path);
                }
                $imageService->delete($ad->image);
            }
        });
    }

    /**
     * Moderation delete: soft-deletes the ad and flags it so the owner can
     * neither see it in their trash nor restore it.
     */
    public function deleteByAdmin(): void
    {
        $this->forceFill(['deleted_by_admin' => true])->saveQuietly();
        $this->delete();
    }

    /** Renewal opens this many days before expiry (matches the expiry reminder). */
    const RENEW_WINDOW_DAYS = 7;

    /**
     * Renewal is for ads that expired or are about to; renewing an active ad
     * at will would let owners bump it to the top of every listing.
     */
    public function canBeRenewed(): bool
    {
        return ! $this->trashed()
            && $this->expires_at !== null
            && $this->expires_at->lte(now()->addDays(self::RENEW_WINDOW_DAYS));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Renewing moves the ad back to the top of listings, so callers only renew expired ads.
     */
    public function renew(): void
    {
        $this->created_at = now();
        $this->expires_at = now()->addDays(self::EXPIRY_DAYS);
        $this->save();

        // The nav only lists categories with active ads, and this ad is active again
        Cache::forget('nav_categories');
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function images()
    {
        return $this->hasMany(AdvertisementImage::class)->orderBy('order');
    }
}
