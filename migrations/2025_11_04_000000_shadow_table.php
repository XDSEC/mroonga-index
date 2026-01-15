<?php

use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $conn   = $schema->getConnection();
        if ($conn->getDriverName() !== 'mysql') {
            throw new Exception('mroonga search requires mysql/mariadb as the database server.');
        }
        if ($conn->selectOne('SELECT 1 AS is_mroonga_supported FROM INFORMATION_SCHEMA.ENGINES WHERE ENGINE = "Mroonga" AND SUPPORT IN ("YES","DEFAULT")')->is_mroonga_supported !== 1) {
            throw new Exception('mroonga search requires Mroonga storage engine to be enabled on the mysql/mariadb server.');
        }

        $prefix = $conn->getTablePrefix();
        $conn->unprepared("CREATE TABLE IF NOT EXISTS `{$prefix}post_index` LIKE `{$prefix}posts`;");
        $conn->unprepared("ALTER TABLE `{$prefix}post_index` ENGINE = Mroonga;");
        $conn->unprepared("INSERT IGNORE INTO `{$prefix}post_index` SELECT * FROM `{$prefix}posts`;");

        $columns   = $conn->getSchemaBuilder()->getColumnListing("posts");
        $cols      = implode(', ', array_map(fn($col) => "`{$col}`", $columns));
        $newValues = implode(', ', array_map(fn($col) => "NEW.`{$col}`", $columns));

        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_ai`;");
        $conn->unprepared(<<<SQL
            CREATE TRIGGER `{$prefix}posts_ai` AFTER INSERT ON `{$prefix}posts`
            FOR EACH ROW
            INSERT INTO `{$prefix}post_index` ({$cols}) VALUES ({$newValues});
        SQL);

        $updatePairs = implode(', ', array_map(fn($col) => "`$col` = NEW.`$col`", $columns));

        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_au`;");
        $conn->unprepared(<<<SQL
            CREATE TRIGGER `{$prefix}posts_au` AFTER UPDATE ON `{$prefix}posts`
            FOR EACH ROW
            UPDATE `{$prefix}post_index` SET {$updatePairs} WHERE `id` = NEW.`id`;
        SQL);

        $discussionColumns   = $conn->getSchemaBuilder()->getColumnListing("discussions");
        $discussionCols      = implode(', ', array_map(fn($col) => "`{$col}`", $discussionColumns));
        $discussionNewValues = implode(', ', array_map(fn($col) => "NEW.`{$col}`", $discussionColumns));

        $conn->unprepared("CREATE TABLE IF NOT EXISTS `{$prefix}discussion_index` LIKE `{$prefix}discussions`;");
        $conn->unprepared("ALTER TABLE `{$prefix}discussion_index` ENGINE = Mroonga;");
        $conn->unprepared("INSERT IGNORE INTO `{$prefix}discussion_index` SELECT * FROM `{$prefix}discussions`;");

        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_ai`;");
        $conn->unprepared(<<<SQL
            CREATE TRIGGER `{$prefix}discussions_ai` AFTER INSERT ON `{$prefix}discussions`
            FOR EACH ROW
            INSERT INTO `{$prefix}discussion_index` ({$discussionCols}) VALUES ({$discussionNewValues});
        SQL);

        $discussionUpdatePairs = implode(', ', array_map(fn($col) => "`$col` = NEW.`$col`", $discussionColumns));

        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_au`;");
        $conn->unprepared(<<<SQL
            CREATE TRIGGER `{$prefix}discussions_au` AFTER UPDATE ON `{$prefix}discussions`
            FOR EACH ROW
            UPDATE `{$prefix}discussion_index` SET {$discussionUpdatePairs} WHERE `id` = NEW.`id`;
        SQL);
    },
    'down' => function (Builder $schema) {
        $conn = $schema->getConnection();
        if ($conn->getDriverName() !== 'mysql') {
            throw new Exception('mroonga search requires mysql/mariadb as the database server.');
        }
        if ($conn->selectOne('SELECT 1 AS is_mroonga_supported FROM INFORMATION_SCHEMA.ENGINES WHERE ENGINE = "Mroonga" AND SUPPORT IN ("YES","DEFAULT")')->is_mroonga_supported !== 1) {
            throw new Exception('mroonga search requires Mroonga storage engine to be enabled on the mysql/mariadb server.');
        }
        $prefix = $conn->getTablePrefix();
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_ai`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_au`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_ai`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_au`;");
        $conn->unprepared("DROP TABLE IF EXISTS `{$prefix}post_index`;");
        $conn->unprepared("DROP TABLE IF EXISTS `{$prefix}discussion_index`;");
    },
];
