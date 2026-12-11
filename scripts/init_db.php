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

// Données du niveau 3 : chaque fichier est chargé seulement si schema.sql contient déjà
// ses tables et sa colonne (livrées par A dans les migrations 002 et 003).
$niveau3 = [
	'seed_niveau3.sql'    => ['tables' => ['audit_log', 'order_status_history'], 'colonne' => ['users', 'email_verified_at']],
	'seed_niveau3_p2.sql' => ['tables' => ['user_preferences'], 'colonne' => ['products', 'seuil_alerte']],
];
$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
$tablesNiveau3 = [];
foreach ($niveau3 as $fichier => ['tables' => $requises, 'colonne' => [$table, $colonne]]) {
	$colonnes = array_column($db->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC), 'name');
	if (array_diff($requises, $tables) !== [] || !in_array($colonne, $colonnes, true)) {
		echo "– $fichier ignoré : schema.sql n'a pas encore ses tables\n";
		continue;
	}
	$db->exec((string)file_get_contents($racine . '/database/' . $fichier));
	echo "✓ $fichier\n";
	array_push($tablesNiveau3, ...$requises);
}

foreach (['users', 'customers', 'categories', 'products', 'orders', 'order_lines', ...$tablesNiveau3] as $table) {
	printf("  %-20s %d ligne(s)\n", $table, (int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn());
}
echo "Base prête : database/database.sqlite\n";
