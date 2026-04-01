<?php

namespace Multek\Review\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Multek\Review\Enums\ReviewStatus;

class Review extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reviewable_type',
        'reviewable_id',
        'author_type',
        'author_id',
        'title',
        'body',
        'rating',
        'status',
        'reply',
        'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'float',
            'status' => ReviewStatus::class,
            'replied_at' => 'datetime',
        ];
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    // Scopes

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Approved);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Pending);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Rejected);
    }

    public function scopeByAuthor(Builder $query, Model $author): Builder
    {
        return $query->where('author_type', $author->getMorphClass())
            ->where('author_id', $author->getKey());
    }

    public function scopeWithRating(Builder $query): Builder
    {
        return $query->whereNotNull('rating');
    }

    public function scopeWithoutRating(Builder $query): Builder
    {
        return $query->whereNull('rating');
    }

    // Actions

    public function approve(): self
    {
        $this->update(['status' => ReviewStatus::Approved]);

        return $this;
    }

    public function reject(): self
    {
        $this->update(['status' => ReviewStatus::Rejected]);

        return $this;
    }

    public function addReply(string $reply): self
    {
        $this->update([
            'reply' => $reply,
            'replied_at' => now(),
        ]);

        return $this;
    }

    // Helpers

    public function isApproved(): bool
    {
        return $this->status === ReviewStatus::Approved;
    }

    public function isPending(): bool
    {
        return $this->status === ReviewStatus::Pending;
    }

    public function isRejected(): bool
    {
        return $this->status === ReviewStatus::Rejected;
    }

    public function hasReply(): bool
    {
        return $this->reply !== null;
    }
}
