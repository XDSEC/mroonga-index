<?php

use Illuminate\Database\Schema\Builder;
use PHPUnit\Framework\TestCase;

final class MigrationTest extends TestCase
{
    public function test_up_creates_shadow_tables_and_triggers(): void
    {
        $connection = new FakeConnection('mysql', 'flarum_', $this->columns());
        $schema     = $this->schema($connection);

        $migration = include __DIR__ . '/../migrations/2025_11_04_000000_shadow_table.php';
        $migration['up']($schema);

        $this->assertSame($this->expectedUpQueries(), $connection->queries);
    }

    public function test_down_drops_shadow_tables_and_triggers(): void
    {
        $connection = new FakeConnection('mysql', 'flarum_', $this->columns());
        $schema     = $this->schema($connection);

        $migration = include __DIR__ . '/../migrations/2025_11_04_000000_shadow_table.php';
        $migration['down']($schema);

        $this->assertSame($this->expectedDownQueries(), $connection->queries);
    }

    private function columns(): array
    {
        return [
            'posts' => ['id', 'discussion_id', 'content', 'number', 'type'],
            'discussions' => ['id', 'title', 'comment_count', 'created_at'],
        ];
    }

    private function expectedUpQueries(): array
    {
        return [
            'CREATE TABLE IF NOT EXISTS `flarum_post_index` LIKE `flarum_posts`;',
            'ALTER TABLE `flarum_post_index` ENGINE = Mroonga;',
            'INSERT IGNORE INTO `flarum_post_index` SELECT * FROM `flarum_posts`;',
            'DROP TRIGGER IF EXISTS `flarum_posts_ai`;',
            'CREATE TRIGGER `flarum_posts_ai` AFTER INSERT ON `flarum_posts` FOR EACH ROW INSERT INTO `flarum_post_index` (`id`, `discussion_id`, `content`, `number`, `type`) VALUES (NEW.`id`, NEW.`discussion_id`, NEW.`content`, NEW.`number`, NEW.`type`);',
            'DROP TRIGGER IF EXISTS `flarum_posts_au`;',
            'CREATE TRIGGER `flarum_posts_au` AFTER UPDATE ON `flarum_posts` FOR EACH ROW UPDATE `flarum_post_index` SET `id` = NEW.`id`, `discussion_id` = NEW.`discussion_id`, `content` = NEW.`content`, `number` = NEW.`number`, `type` = NEW.`type` WHERE `id` = NEW.`id`;',
            'CREATE TABLE IF NOT EXISTS `flarum_discussion_index` LIKE `flarum_discussions`;',
            'ALTER TABLE `flarum_discussion_index` ENGINE = Mroonga;',
            'INSERT IGNORE INTO `flarum_discussion_index` SELECT * FROM `flarum_discussions`;',
            'DROP TRIGGER IF EXISTS `flarum_discussions_ai`;',
            'CREATE TRIGGER `flarum_discussions_ai` AFTER INSERT ON `flarum_discussions` FOR EACH ROW INSERT INTO `flarum_discussion_index` (`id`, `title`, `comment_count`, `created_at`) VALUES (NEW.`id`, NEW.`title`, NEW.`comment_count`, NEW.`created_at`);',
            'DROP TRIGGER IF EXISTS `flarum_discussions_au`;',
            'CREATE TRIGGER `flarum_discussions_au` AFTER UPDATE ON `flarum_discussions` FOR EACH ROW UPDATE `flarum_discussion_index` SET `id` = NEW.`id`, `title` = NEW.`title`, `comment_count` = NEW.`comment_count`, `created_at` = NEW.`created_at` WHERE `id` = NEW.`id`;',
        ];
    }

    private function expectedDownQueries(): array
    {
        return [
            'DROP TRIGGER IF EXISTS `flarum_posts_ai`;',
            'DROP TRIGGER IF EXISTS `flarum_posts_au`;',
            'DROP TRIGGER IF EXISTS `flarum_discussions_ai`;',
            'DROP TRIGGER IF EXISTS `flarum_discussions_au`;',
            'DROP TABLE IF EXISTS `flarum_post_index`;',
            'DROP TABLE IF EXISTS `flarum_discussion_index`;',
        ];
    }

    private function schema(FakeConnection $connection): Builder
    {
        $schema = $this->getMockBuilder(Builder::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getConnection'])
            ->getMock();

        $schema->method('getConnection')->willReturn($connection);

        return $schema;
    }
}

final class FakeSchemaBuilder
{
    public function __construct(private array $columns)
    {
    }

    public function getColumnListing(string $table): array
    {
        return $this->columns[$table] ?? [];
    }
}

final class FakeConnection
{
    public array $queries = [];

    public function __construct(
        private string $driverName,
        private string $tablePrefix,
        private array $columns
    ) {
    }

    public function getDriverName(): string
    {
        return $this->driverName;
    }

    public function selectOne(string $query): object
    {
        return (object) ['is_mroonga_supported' => 1];
    }

    public function getTablePrefix(): string
    {
        return $this->tablePrefix;
    }

    public function unprepared(string $sql): void
    {
        $this->queries[] = $this->normalize($sql);
    }

    public function getSchemaBuilder(): FakeSchemaBuilder
    {
        return new FakeSchemaBuilder($this->columns);
    }

    private function normalize(string $sql): string
    {
        return preg_replace('/\\s+/', ' ', trim($sql));
    }
}
