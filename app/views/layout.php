<?php
/** @var string $titre @var string $contenu @var ?array $user @var array $flashs @var string $nonce */
$roleLabels = ['vendeur' => 'Vendeur', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'];

// Menu construit depuis la même matrice de droits que les routes : un lien n'apparaît
// que si la route correspondante l'autorise (pas de lien mort, pas de lien interdit).
$menu = [];
if ($user !== null) {
	$entrees = [
		['/clients', 'Clients', 'clients.voir'],
		['/articles', 'Articles', 'articles.voir'],
		['/categories', 'Catégories', 'categories.gerer'],
		['/tableau-de-bord', 'Tableau de bord', 'tableau.voir'],
	];
	foreach ($entrees as [$url, $libelle, $droit]) {
		if (peut($droit, $user)) {
			$menu[] = [$url, $libelle];
		}
	}
	if (peut('clients.restaurer', $user) || peut('articles.gerer', $user)) {
		$menu[] = ['/corbeille', 'Corbeille'];
	}
	// Lien « Comptes » (admin) : à ajouter par A quand la page /comptes existera.
}

// Client connecté
$client = clientConnecte();
$chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
$nombreArticlesPanier = nombreArticlesPanier();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= e($titre) ?> — Patte &amp; Compagnie</title>
	<link rel="stylesheet" href="/styles.css">
	<link rel="icon" href="/logo.svg" type="image/svg+xml">
</head>

<body>
	<a class="lien-evitement" href="#contenu">Aller au contenu</a>
	<header class="entete">
		<div class="conteneur entete-interieur">
			<a class="logo" href="/"><img src="/logo.svg" alt="" width="32" height="32"> Patte &amp; Compagnie</a>

			<!-- Navigation panier (toujours visible sauf pour staff connecté) -->
			<?php if ($user === null): ?>
				<nav class="menu" aria-label="Panier">
					<a href="/panier" class="panier-lien" title="Mon panier">
						🛒
						<?php if ($nombreArticlesPanier > 0): ?>
							<span class="panier-compteur"><?= (int)$nombreArticlesPanier ?></span>
						<?php endif; ?>
					</a>
				</nav>
			<?php endif; ?>

			<?php if ($user !== null): ?>
				<!-- Menu staff -->
				<nav class="menu" aria-label="Menu principal">
					<?php foreach ($menu as [$url, $libelle]): ?>
						<?php $actif = $chemin === $url || str_starts_with($chemin, $url . '/'); ?>
						<a href="<?= e($url) ?>" class="<?= $actif ? 'menu-actif' : '' ?>" <?= $actif ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="compte">
					<a href="/profil" class="lien-compte" title="Mon profil">👤 <?= e($user['nom']) ?> <span
							class="role">(<?= e($roleLabels[$user['role']] ?? $user['role']) ?>)</span></a>
					<form method="POST" action="/deconnexion" class="formulaire-inline">
						<?= champCsrf() ?>
						<button type="submit" class="lien-bouton">Déconnexion</button>
					</form>
				</div>
			<?php elseif ($client !== null): ?>
				<!-- Menu client connecté -->
				<nav class="menu" aria-label="Menu client">
					<a href="/client/mon-compte" class="<?= $chemin === '/client/mon-compte' || str_starts_with($chemin, '/client/') ? 'menu-actif' : '' ?>" <?= $chemin === '/client/mon-compte' || str_starts_with($chemin, '/client/') ? 'aria-current="page"' : '' ?>>Mon compte</a>
				</nav>
				<div class="compte">
					<span class="lien-compte">👤 <?= e($client['prenom']) ?> <?= e($client['nom']) ?></span>
					<form method="POST" action="/client/deconnexion" class="formulaire-inline">
						<?= champCsrf() ?>
						<button type="submit" class="lien-bouton">Déconnexion</button>
					</form>
				</div>
			<?php else: ?>
				<!-- Visiteur non connecté -->
				<nav class="menu" aria-label="Menu principal">
					<a href="/client/connexion" class="bouton-lien">Connexion</a>
					<a href="/client/inscription" class="bouton-lien">Inscription</a>
				</nav>
			<?php endif; ?>
		</div>
	</header>

	<main class="conteneur" id="contenu">
		<?php foreach ($flashs as $f): ?>
			<div class="message message-<?= e($f['type']) ?>" role="<?= $f['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<span aria-hidden="true"><?= $f['type'] === 'erreur' ? '⚠' : '✔' ?></span>
				<?= e($f['message']) ?>
			</div>
		<?php endforeach; ?>

		<?= $contenu ?>
	</main>

	<footer class="pied">
		<p>Patte &amp; Compagnie — startup animalerie : accessoires, animaux, nourriture &amp; soins</p>
	</footer>
	<script src="/app.js" nonce="<?= e($nonce ?? '') ?>"></script>
</body>

</html>