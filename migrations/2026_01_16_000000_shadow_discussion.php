<?php
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $conn = $schema->getConnection();
        if ($conn->getDriverName() !== 'mysql') {
            throw new Exception('mroonga search requires mysql/mariadb as the database server.');
        }
        if ($conn->selectOne('SELECT 1 AS is_mroonga_supported FROM INFORMATION_SCHEMA.ENGINES WHERE ENGINE = "Mroonga" AND SUPPORT IN ("YES","DEFAULT")')->is_mroonga_supported !== 1) {
            throw new Exception('mroonga search requires Mroonga storage engine to be enabled on the mysql/mariadb server.');
        }

        $prefix = $conn->getTablePrefix();
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_bd`;");
        $conn->unprepared(<<<SQL
            CREATE TRIGGER `{$prefix}posts_au` BEFORE DELETE ON `{$prefix}posts`
            FOR EACH ROW
            DELETE FROM `{$prefix}post_index` WHERE id = OLD.id;
        SQL);
        XDSEC\Search\create_shadow_table($conn, 'discussions', 'discussion_index');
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
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}posts_bd`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_ai`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_au`;");
        $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}discussions_bd`;");
        $conn->unprepared("DROP TABLE IF EXISTS `{$prefix}discussion_index`;");
    },
];
