<?php
namespace XDSEC\Search;

function create_shadow_table(\Illuminate\Database\Connection $conn, string $from, string $to, bool $skipbd = false)
{
    $prefix = $conn->getTablePrefix();
    $conn->unprepared("CREATE TABLE IF NOT EXISTS `{$prefix}{$to}` LIKE {$prefix}{$from};");
    $conn->unprepared("ALTER TABLE `{$prefix}{$to}` ENGINE = Mroonga;");
    $conn->unprepared("INSERT IGNORE INTO `{$prefix}{$to}` SELECT * FROM `{$prefix}{$from}`;");

    $columns   = $conn->getSchemaBuilder()->getColumnListing($from);
    $cols      = implode(', ', array_map(fn($col) => "`{$col}`", $columns));
    $newValues = implode(', ', array_map(fn($col) => "NEW.`{$col}`", $columns));

    $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}{$from}_ai`;");
    $conn->unprepared(<<<SQL
        CREATE TRIGGER `{$prefix}{$from}_ai` AFTER INSERT ON `{$prefix}{$from}`
        FOR EACH ROW
        INSERT INTO `{$prefix}{$to}` ({$cols}) VALUES ({$newValues});
    SQL);

    $updatePairs = implode(', ', array_map(fn($col) => "`$col` = NEW.`$col`", $columns));

    $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}{$from}_au`;");
    $conn->unprepared(<<<SQL
        CREATE TRIGGER `{$prefix}{$from}_au` AFTER UPDATE ON `{$prefix}{$from}`
        FOR EACH ROW
        UPDATE `{$prefix}{$to}` SET {$updatePairs} WHERE `id` = NEW.`id`;
    SQL);

    if ($skipbd) {
        return;
    }

    $conn->unprepared("DROP TRIGGER IF EXISTS `{$prefix}{$from}_bd`;");
    $conn->unprepared(<<<SQL
        CREATE TRIGGER `{$prefix}{$from}_bd` BEFORE DELETE ON `{$prefix}{$from}`
        FOR EACH ROW
        DELETE FROM `{$prefix}{$to}` WHERE id = OLD.id;
    SQL);
}
