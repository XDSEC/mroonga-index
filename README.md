# Mroonga Index (Flarum Extension)

Mroonga Index replaces Flarum’s default MySQL fulltext search with Mroonga-backed shadow indexes for both posts and discussions. It keeps `post_index` and `discussion_index` tables in sync via triggers so search queries stay fast and consistent.

## Requirements
- Flarum 1.x
- MySQL or MariaDB with the Mroonga storage engine enabled
- PHP 8.1+ and Composer for local development

## Install & Enable
1) In your Flarum project root: `composer require xdsec/mroonga-index`
2) Enable the extension via the Flarum admin UI or CLI: `php flarum extension:enable xdsec-mroonga-index`
3) Run migrations: `php flarum migrate`
4) Verify tables: `post_index` and `discussion_index` should exist and use the Mroonga engine; triggers `posts_ai/posts_au` and `discussions_ai/discussions_au` should be present.

## How It Works
- `post_index` and `discussion_index` mirror `posts` and `discussions` with Mroonga as the engine.
- Insert/update triggers keep the shadow tables synchronized.
- Search swaps to the shadow tables while preserving Flarum’s result ordering (title match, then content relevance).

## Development & Testing
Clone this repo, install dependencies, and run tests:

```bash
composer install
php vendor/bin/phpunit
```

Tests are focused on migration SQL generation and trigger wiring; they run without a live database.
