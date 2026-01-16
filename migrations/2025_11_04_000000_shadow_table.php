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

        XDSEC\Search\create_shadow_table($conn, 'posts', 'post_index', true);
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
        $conn->unprepared("DROP TABLE IF EXISTS `{$prefix}post_index`;");
    },
];
