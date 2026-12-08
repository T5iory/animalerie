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
		<span class="hero-surtitre">Animalerie à Antananarivo</span>
		<h1>Tout pour le bonheur de vos compagnons</h1>
		<p class="hero-sous-titre">Nourriture, accessoires, soins et animaux : parcourez nos articles, réservez en ligne et retirez votre commande en boutique.</p>
		<div class="groupe-boutons" style="margin-top: var(--e5);">
			<a class="bouton accent" href="#catalogue">Voir les articles</a>
			<?php if (clientConnecte() === null): ?>
				<a class="bouton bouton-principal" href="/client/inscription">Créer un compte</a>
			<?php else: ?>
				<a class="bouton bouton-principal" href="/client/mon-compte">Mon compte</a>
			<?php endif; ?>
		</div>
	</div>
	<img src="/images/chiot.jpg" alt="Chiot couché dans l'herbe" width="1000" height="667">
</section>

<ul class="atouts" aria-label="Nos engagements">
	<li><span class="atout-icone" aria-hidden="true">🏪</span><div><strong>Retrait en boutique</strong><span class="muted">Commande prête en 24 h</span></div></li>
	<li><span class="atout-icone" aria-hidden="true">💬</span><div><strong>Conseils d'experts</strong><span class="muted">Une équipe passionnée</span></div></li>
	<li><span class="atout-icone" aria-hidden="true">🩺</span><div><strong>Animaux suivis</strong><span class="muted">Vaccinés et en bonne santé</span></div></li>
	<li><span class="atout-icone" aria-hidden="true">💳</span><div><strong>Paiement au retrait</strong><span class="muted">Aucun paiement en ligne</span></div></li>
</ul>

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
			<?php foreach ($articles as $a): $stock = (int)$a['stock']; ?>
				<li class="carte article slide-up <?= $stock === 0 ? 'article-epuise' : '' ?>">
					<div class="article-photo">
						<img src="<?= e(imageArticle($a)) ?>" alt="" width="600" height="450" loading="lazy">
						<span class="article-categorie"><?= e($a['categorie']) ?></span>
						<?php if ($stock === 0): ?>
							<span class="article-stock etiquette etiquette-danger">✖ Épuisé</span>
						<?php elseif ($stock <= 3): ?>
							<span class="article-stock etiquette etiquette-alerte">Plus que <?= $stock ?></span>
						<?php endif; ?>
					</div>
					<div class="article-corps">
						<h3><?= e($a['nom']) ?></h3>
						<p class="muted"><?= e($a['description']) ?></p>
						<div class="article-bas">
							<p class="article-prix"><?= ariary($a['prix']) ?></p>
							<?php if ($stock > 0): ?>
								<form method="POST" action="/panier/ajouter" class="ajouter-panier">
									<?= champCsrf() ?>
									<input type="hidden" name="product_id" value="<?= (int)$a['id'] ?>">
									<input type="hidden" name="quantite" value="1">
									<button type="submit" class="bouton accent" aria-label="Ajouter « <?= e($a['nom']) ?> » au panier">🛒 Ajouter</button>
								</form>
							<?php endif; ?>
						</div>
					</div>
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

<section class="section" id="comment-acheter">
	<h2>Comment acheter ?</h2>
	<ol class="etapes">
		<li>
			<img src="/images/nourriture.jpg" alt="" width="600" height="375" loading="lazy">
			<div><h3>Choisissez</h3><p class="muted">Parcourez le catalogue et ajoutez vos articles au panier, sans créer de compte.</p></div>
		</li>
		<li>
			<img src="/images/chaton.jpg" alt="" width="600" height="375" loading="lazy">
			<div><h3>Réservez</h3><p class="muted">Connectez-vous ou créez votre compte client, puis confirmez la commande.</p></div>
		</li>
		<li>
			<img src="/images/accessoires.jpg" alt="" width="600" height="375" loading="lazy">
			<div><h3>Retirez</h3><p class="muted">Votre commande vous attend en boutique : vous payez sur place.</p></div>
		</li>
	</ol>
</section>
