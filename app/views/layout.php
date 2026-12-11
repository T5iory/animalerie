<?php
/** @var string $titre @var string $contenu @var ?array $user @var array $flashs @var string $nonce */

// Menu construit depuis la même matrice de droits que les routes : un lien n'apparaît
// que si la route correspondante l'autorise (pas de lien mort, pas de lien interdit).
$menu = [];
if ($user !== null) {
	$entrees = [
		['/clients', t('menu.clients'), 'clients.voir'],
		['/ventes', t('menu.ventes'), 'ventes.voir'],
		['/articles', t('menu.articles'), 'articles.voir'],
		['/categories', t('menu.categories'), 'categories.gerer'],
		['/tableau-de-bord', t('menu.tableau'), 'tableau.voir'],
		['/comptes', t('menu.comptes'), 'comptes.gerer'],
		['/admin/journal', t('menu.journal'), 'journal.voir'],
	];
	foreach ($entrees as [$url, $libelle, $droit]) {
		if (peut($droit, $user)) {
			$menu[] = [$url, $libelle];
		}
	}
	if (peut('clients.restaurer', $user) || peut('articles.gerer', $user)) {
		$menu[] = ['/corbeille', t('menu.corbeille')];
	}
}

// Client connecté
$client = clientConnecte();
$chemin = parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/';
$nombreArticlesPanier = nombreArticlesPanier();
?>
<!DOCTYPE html>
<html lang="<?= e(langueCourante()) ?>">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= e($titre) ?> — Patte &amp; Compagnie</title>
	<link rel="stylesheet" href="/styles.css">
	<link rel="icon" href="/logo.svg" type="image/svg+xml">
</head>

<body>
	<a class="lien-evitement" href="#contenu">Aller au contenu</a>
	<header class="entete <?= $user !== null ? 'entete-equipe' : '' ?>">
		<div class="conteneur entete-interieur">
			<a class="logo" href="/"><img src="/logo.svg" alt="" width="32" height="32"> Patte &amp; Compagnie</a>

			<?php if ($user !== null): ?>
				<!-- Équipe connectée : menu construit depuis la matrice des droits -->
				<nav class="menu" aria-label="<?= e(t('menu.principal')) ?>">
					<?php foreach ($menu as [$url, $libelle]): ?>
						<?php $actif = $chemin === $url || str_starts_with($chemin, $url . '/'); ?>
						<a href="<?= e($url) ?>" class="<?= $actif ? 'menu-actif' : '' ?>" <?= $actif ? 'aria-current="page"' : '' ?>><?= e($libelle) ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="compte">
					<a href="/profil" class="lien-compte" title="<?= e(t('menu.profil')) ?>"><?= icone('utilisateur') ?> <?= e($user['nom']) ?>&nbsp;<span class="role">(<?= e(t('role.' . $user['role'])) ?>)</span></a>
					<form method="POST" action="/deconnexion" class="formulaire-inline">
						<?= champCsrf() ?>
						<button type="submit" class="lien-bouton"><?= e(t('menu.deconnexion')) ?></button>
					</form>
				</div>
			<?php else: ?>
				<!-- Site public : catalogue, panier, compte client, accès équipe -->
				<nav class="menu" aria-label="Menu principal">
					<a href="/#catalogue">Nos articles</a>
					<a href="/#comment-acheter">Comment acheter</a>
				</nav>
				<div class="actions-entete">
					<a href="/panier" class="panier-pastille <?= $chemin === '/panier' ? 'menu-actif' : '' ?>">
						<?= icone('panier') ?> Panier<?php if ($nombreArticlesPanier > 0): ?> <span class="panier-compteur" aria-label="<?= (int)$nombreArticlesPanier ?> article(s)"><?= (int)$nombreArticlesPanier ?></span><?php endif; ?>
					</a>
					<?php if ($client !== null): ?>
						<a href="/client/mon-compte" class="bouton-lien"><?= icone('utilisateur') ?> <?= e($client['prenom']) ?></a>
						<form method="POST" action="/client/deconnexion" class="formulaire-inline">
							<?= champCsrf() ?>
							<button type="submit" class="lien-bouton">Déconnexion</button>
						</form>
					<?php else: ?>
						<a href="/client/connexion" class="bouton-lien">Connexion</a>
						<a href="/client/inscription" class="bouton-lien">Inscription</a>
					<?php endif; ?>
					<a href="/connexion" class="lien-equipe" title="Connexion des vendeurs, gestionnaires et administrateurs">Espace équipe</a>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<!-- Perte de connexion : affiché par app.js. Les data-* sont les textes dont le script a besoin. -->
	<div id="hors-ligne" class="bandeau-hors-ligne" role="status"
		data-echec="<?= e(t('reseau.echec')) ?>"
		data-erreur="<?= e(t('reseau.erreur_serveur')) ?>"
		data-champs="<?= e(t('reseau.champs')) ?>"><p hidden><?= icone('hors-ligne') ?> <?= e(t('reseau.hors_ligne')) ?></p></div>

	<template id="modele-echec">
		<div class="message message-erreur echec-envoi" role="alert" tabindex="-1">
			<p><?= icone('alerte') ?> <span class="echec-texte"></span></p>
			<button type="button" class="bouton secondaire"><?= icone('restaurer') ?> <?= e(t('bouton.reessayer')) ?></button>
		</div>
	</template>

	<main class="conteneur" id="contenu" tabindex="-1">
		<?php if ($user !== null && !$user['email_verifie']): ?>
			<div class="message message-alerte bandeau-verification" role="status">
				<p><?= icone('alerte') ?> <strong>Vérifiez votre adresse e-mail</strong> (<?= e($user['email']) ?>). En attendant, vous ne pouvez ni enregistrer de vente ni changer de mot de passe.</p>
				<form method="POST" action="/verifier-email/renvoyer" class="formulaire-inline">
					<?= champCsrf() ?>
					<button type="submit" class="bouton secondaire" data-chargement="Envoi…">Renvoyer le lien</button>
				</form>
			</div>
		<?php endif; ?>

		<?php foreach ($flashs as $f): ?>
			<div class="message message-<?= e($f['type']) ?>" role="<?= $f['type'] === 'erreur' ? 'alert' : 'status' ?>">
				<span aria-hidden="true"><?= icone(['erreur' => 'alerte', 'alerte' => 'alerte', 'info' => 'info'][$f['type']] ?? 'valide') ?></span>
				<?= e($f['message']) ?>
			</div>
		<?php endforeach; ?>

		<?= $contenu ?>
	</main>

	<footer class="pied">
		<div class="conteneur">
			<div class="pied-grille">
				<div>
					<h2>Patte &amp; Compagnie</h2>
					<p>Accessoires, animaux, nourriture et soins : tout pour le bien-être de vos compagnons, avec les conseils d'une équipe passionnée.</p>
				</div>
				<div>
					<h2>La boutique</h2>
					<ul>
						<li>Antananarivo, Analakely</li>
						<li>Lundi – samedi, 8 h – 18 h</li>
						<li>Retrait et paiement en boutique</li>
					</ul>
				</div>
				<div>
					<h2>Liens utiles</h2>
					<ul>
						<li><a href="/#catalogue">Nos articles</a></li>
						<li><a href="/client/mon-compte">Mon compte client</a></li>
						<li><a href="/connexion">Espace équipe</a></li>
						<li><a href="/credits-photos">Crédits des photos</a></li>
					</ul>
				</div>
			</div>
			<p class="pied-bas petit">© <?= date('Y') ?> Patte &amp; Compagnie — photos réelles issues de Wikimedia Commons, sous licences libres.</p>
		</div>
	</footer>
	<script src="/app.js" nonce="<?= e($nonce ?? '') ?>"></script>
</body>

</html>