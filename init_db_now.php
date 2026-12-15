<?php
$base = __DIR__ . '/database/database.sqlite';

if (is_file($base)) {
    copy($base, $base . '.bak');
    unlink($base);
    echo "Ancienne base sauvegardée : database/database.sqlite.bak\n";
}

$db = new PDO('sqlite:' . $base);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

foreach (['schema.sql', 'seed.sql', 'seed_niveau3.sql', 'seed_niveau3_p2.sql'] as $fichier) {
    $sql = file_get_contents(__DIR__ . '/database/' . $fichier);
    $db->exec($sql);
    echo "✓ $fichier\n";
}

$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY rowid")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    printf("  %-20s %d ligne(s)\n", $table, (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn());
}
echo "Base prête : database/database.sqlite\n";
