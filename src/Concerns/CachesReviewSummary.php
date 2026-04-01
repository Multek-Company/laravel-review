<?php

namespace Multek\Review\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Multek\Review\DTOs\ReviewSummary;
use Multek\Review\Enums\ReviewStatus;

trait CachesReviewSummary
{
    public function reviewSummary(): ReviewSummary
    {
        if (! config('review.cache.enabled', true)) {
            return $this->buildReviewSummary();
        }

        $key = static::buildReviewCacheKey($this->getMorphClass(), $this->getKey());
        $ttl = config('review.cache.ttl', 3600);
        $store = config('review.cache.store');

        $cached = Cache::store($store)->get($key);

        if ($cached !== null) {
            return ReviewSummary::fromArray($cached);
        }

        $summary = $this->buildReviewSummary();

        Cache::store($store)->put($key, $summary->toArray(), $ttl);

        return $summary;
    }

    public function buildReviewSummary(): ReviewSummary
    {
        $min = (int) config('review.min_rating', 1);
        $max = (int) config('review.max_rating', 5);

        $rows = DB::table('reviews')
            ->select(DB::raw('CAST(rating AS INTEGER) as rating, COUNT(*) as count'))
            ->where('reviewable_type', $this->getMorphClass())
            ->where('reviewable_id', $this->getKey())
            ->where('status', ReviewStatus::Approved->value)
            ->whereNull('deleted_at')
            ->groupBy(DB::raw('CAST(rating AS INTEGER)'))
            ->get();

        return ReviewSummary::fromAggregates($rows->all(), $max, $min);
    }

    public function refreshReviewSummary(): ReviewSummary
    {
        $key = static::buildReviewCacheKey($this->getMorphClass(), $this->getKey());
        Cache::store(config('review.cache.store'))->forget($key);

        return $this->reviewSummary();
    }

    public static function buildReviewCacheKey(string $type, mixed $id): string
    {
        $prefix = config('review.cache.prefix', 'review_');

        return $prefix . $type . '_' . $id;
    }
}
