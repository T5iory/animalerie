<?php
/** @var array $articles @var int $total @var int $pages @var int $page @var array $filtres @var array $categories */
// Adresse du catalogue en conservant la recherche et la catégorie choisies
$url = fn(array $changements) => '/?' . http_build_query(array_filter(array_merge(
	['q' => $filtres['q'], 'categorie' => $filtres['categorie'] ?: '', 'page' => $page],
	$changements
), fn($v) => $v !== '' && $v !== null)) . '#catalogue';
$filtresActifs = $filtres['q'] !== '' || $filtres['categorie'] > 0;
?>
<section class="hero hero-photo slide-up">
	<div class="hero-texte">
		<h1>🐾 Bienvenue chez Patte &amp; Compagnie</h1>
		<p class="hero-sous-titre">Tout pour vos animaux : accessoires, animaux, nourriture et soins. Parcourez nos articles, sans créer de compte.</p>
		<div class="groupe-boutons" style="justify-content: center; margin-top: var(--e5);">
			<a class="bouton accent" href="#catalogue">Voir les articles</a>
			<a class="bouton bouton-principal" href="/client/inscription">Créer un compte</a>
		</div>
	</div>
	<img src="/images/chiot.jpg" alt="Chiot couché dans l'herbe" width="1000" height="667">
</section>

<section class="section" id="catalogue">
	<h2>Nos articles <span class="badge"><?= (int)$total ?></span></h2>

	<?php // Photo d'illustration par catégorie ; une catégorie sans photo garde un simple bouton
	$photos = [
		'Nourriture'  => ['nourriture', 'Chatons qui mangent'],
		'Accessoires' => ['accessoires', 'Chien portant un harnais et un manteau'],
		'Soins'       => ['soins', 'Chien mouillé pendant son bain'],
		'Animaux'     => ['animaux', 'Petit lapin assis sur un tapis'],
	];
	?>
	<nav class="onglets" aria-label="Catégories">
		<?php foreach ($categories as $c): ?>
			<?php $actif = (int)$c['id'] === $filtres['categorie']; $photo = $photos[$c['nom']] ?? null; ?>
			<a class="tuile <?= $actif ? 'tuile-active' : '' ?>" href="<?= e($url(['categorie' => (int)$c['id'], 'page' => 1])) ?>" <?= $actif ? 'aria-current="true"' : '' ?>>
				<?php if ($photo !== null): ?><img src="/images/<?= e($photo[0]) ?>.jpg" alt="<?= e($photo[1]) ?>" width="600" height="400"><?php endif; ?>
				<span><?= $actif ? '✔ ' : '' ?><?= e($c['nom']) ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php if ($filtres['categorie'] > 0): ?>
		<p><a class="lien" href="<?= e($url(['categorie' => '', 'page' => 1])) ?>">← Toutes les catégories</a></p>
	<?php endif; ?>

	<form method="GET" action="/" class="filtres" role="search">
		<label class="sr-only" for="q">Rechercher un article</label>
		<input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" placeholder="Rechercher un article…">
		<?php if ($filtres['categorie'] > 0): ?>
			<input type="hidden" name="categorie" value="<?= (int)$filtres['categorie'] ?>">
		<?php endif; ?>
		<button type="submit" class="bouton">Rechercher</button>
		<?php if ($filtresActifs): ?>
			<a class="lien" href="/#catalogue">Réinitialiser</a>
		<?php endif; ?>
	</form>

	<?php if (empty($articles)): ?>
		<div class="carte etat-vide">
			<p class="etat-vide-icone" aria-hidden="true">📦</p>
			<p><strong><?= $filtresActifs ? 'Aucun article ne correspond à votre recherche.' : 'Aucun article proposé pour le moment.' ?></strong></p>
			<?php if ($filtresActifs): ?><a class="bouton accent" href="/#catalogue">Voir tous les articles</a><?php endif; ?>
		</div>
	<?php else: ?>
		<ul class="grille-articles">
			<?php foreach ($articles as $a): ?>
				<li class="carte article slide-up">
					<p class="muted petit"><?= e($a['categorie']) ?></p>
					<h3><?= e($a['nom']) ?></h3>
					<p class="muted"><?= e($a['description']) ?></p>
					<p class="article-prix"><?= ariary($a['prix']) ?></p>
					<?php if ((int)$a['stock'] > 0): ?>
						<span class="etiquette etiquette-ok">✔ Disponible</span>
						<form method="POST" action="/panier/ajouter" class="ajouter-panier">
							<?= champCsrf() ?>
							<?= champEnvoiUnique() ?>
							<input type="hidden" name="product_id" value="<?= (int)$a['id'] ?>">
							<input type="hidden" name="quantite" value="1">
							<button type="submit" class="bouton accent">🛒 Ajouter au panier</button>
						</form>
					<?php else: ?>
						<span class="etiquette etiquette-danger">✖ Épuisé</span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ($pages > 1): ?>
			<nav class="pagination" aria-label="Pagination">
				<?php for ($p = 1; $p <= $pages; $p++): ?>
					<a class="page <?= $p === $page ? 'page-active' : '' ?>" href="<?= e($url(['page' => $p])) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
				<?php endfor; ?>
				<span class="muted">Page <?= (int)$page ?> / <?= (int)$pages ?> — <?= (int)$total ?> article(s)</span>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</section>

<section class="section">
	<div class="carte bloc-photo">
		<img src="/images/chaton.jpg" alt="Chaton tigré" width="800" height="533" loading="lazy">
		<div>
			<h2>Comment acheter ?</h2>
			<p>Ajoutez les articles à votre panier, puis passez commande en ligne. Vous pouvez créer un compte pour suivre l'historique de vos commandes.</p>
		</div>
	</div>
</section>

<details class="credits petit muted">
	<summary>Crédits des photos (Wikimedia Commons, images redimensionnées et recadrées à l'affichage)</summary>
	<ul>
		<li><a href="https://commons.wikimedia.org/wiki/File:2017-07-06_Hunde_Berlin-Karow_06.jpg" rel="noopener">chiot</a> : Meine Mutter (Erlaubnis liegt vor), <a href="https://creativecommons.org/licenses/by-sa/4.0" rel="noopener">CC BY-SA 4.0</a></li>
		<li><a href="https://commons.wikimedia.org/wiki/File:A_seemingly_innocent_kitten_(Pixabay).jpg" rel="noopener">chaton</a> : ksphotofive, <a href="http://creativecommons.org/publicdomain/zero/1.0/deed.en" rel="noopener">CC0</a></li>
		<li><a href="https://commons.wikimedia.org/wiki/File:Feral_mother_cat_and_kittens.JPG" rel="noopener">nourriture</a> : Jeff the Obscure, <a href="http://creativecommons.org/publicdomain/zero/1.0/deed.en" rel="noopener">CC0</a></li>
		<li><a href="https://commons.wikimedia.org/wiki/File:K%C3%B6-Hund_mit_Nerz,_Januar_2012.jpg" rel="noopener">accessoires</a> : Kürschner, Public domain</li>
		<li><a href="https://commons.wikimedia.org/wiki/File:Cute_bath_dog.jpg" rel="noopener">soins</a> : Kjeldgaardcameron, <a href="https://creativecommons.org/licenses/by-sa/4.0" rel="noopener">CC BY-SA 4.0</a></li>
		<li><a href="https://commons.wikimedia.org/wiki/File:Mini_rex_bunny.jpg" rel="noopener">animaux</a> : Padaguan, <a href="https://creativecommons.org/licenses/by-sa/4.0" rel="noopener">CC BY-SA 4.0</a></li>
	</ul>
</details>
