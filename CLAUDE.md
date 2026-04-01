# CLAUDE.md — laravel-review

## Package Overview
Polymorphic review/rating system for Laravel. Adds reviews to any Eloquent model with caching, moderation, and events. Backend-only — no routes or frontend.

## Key Architecture
- **HasReviews** trait: attach to reviewable models (Product, etc.)
- **CanReview** trait: attach to author models (User, etc.)
- **ReviewSummary** DTO: cached aggregate (avg, count, distribution) per reviewable
- **ReviewObserver**: handles events and cache invalidation
- **ReviewStatus** enum: pending | approved | rejected

## Commands
```bash
composer install
vendor/bin/pest          # run tests
vendor/bin/pint --test   # check code style
```

## Conventions
- Namespace: `Multek\Review`
- Config key: `review`
- Migration: `create_reviews_table`
- All ratings validated against config min/max/decimals
- Cache invalidated lazily via observer (no DB query on write path)
