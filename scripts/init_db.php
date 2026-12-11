<?php
/*
 * Recrée la base SQLite depuis database/schema.sql et les fichiers database/seed*.sql.
 * Usage (depuis la racine du projet) :  php scripts/init_db.php
 * L'ancienne base est d'abord copiée en database/database.sqlite.bak.
 * Ne dépend pas de l'outil sqlite3 : seule l'extension PHP pdo_sqlite est nécessaire.
 */
declare(strict_types=1);

$racine = dirname(__DIR__);
$base   = $racine . '/database/database.sqlite';

if (PHP_SAPI !== 'cli') {
	exit("À lancer en ligne de commande.\n");
}

if (is_file($base)) {
	copy($base, $base . '.bak');
	unlink($base);
	echo "Ancienne base sauvegardée : database/database.sqlite.bak\n";
}

$db = new PDO('sqlite:' . $base);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

foreach (['schema.sql', 'seed.sql', 'seed_niveau3.sql', 'seed_niveau3_p2.sql'] as $fichier) {
	$db->exec((string)file_get_contents($racine . '/database/' . $fichier));
	echo "✓ $fichier\n";
}

$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY rowid")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
	printf("  %-20s %d ligne(s)\n", $table, (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn());
}
echo "Base prête : database/database.sqlite\n";
