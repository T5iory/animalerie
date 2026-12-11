<?php
/*
 * Recrée la base SQLite depuis database/schema.sql + database/seed.sql.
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

foreach (['schema.sql', 'seed.sql'] as $fichier) {
	$db->exec((string)file_get_contents($racine . '/database/' . $fichier));
	echo "✓ $fichier\n";
}

// Données du niveau 3 : chargées seulement si schema.sql contient déjà ses tables (tâche A1)
$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
$colonnes = array_column($db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC), 'name');
$niveau3 = ['audit_log', 'order_status_history'];
if (in_array('email_verified_at', $colonnes, true) && array_diff($niveau3, $tables) === []) {
	$db->exec((string)file_get_contents($racine . '/database/seed_niveau3.sql'));
	echo "✓ seed_niveau3.sql\n";
} else {
	echo "– seed_niveau3.sql ignoré : schema.sql n'a pas encore les tables du niveau 3\n";
	$niveau3 = [];
}

foreach (['users', 'customers', 'categories', 'products', 'orders', 'order_lines', ...$niveau3] as $table) {
	printf("  %-20s %d ligne(s)\n", $table, (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn());
}
echo "Base prête : database/database.sqlite\n";
