<?php
/** @var array $produits @var float $total */
?>
<section class="section">
	<h2>Mon panier</h2>

	<div class="panier">
		<div class="panier-articles">
			<?php foreach ($produits as $p): ?>
				<div class="carte panier-article slide-up">
					<img class="vignette panier-vignette" src="<?= e(imageArticle($p)) ?>" alt="" width="96" height="96">
					<div>
						<p class="muted petit"><?= e($p['categorie']) ?></p>
						<h3><?= e($p['nom']) ?></h3>
						<p class="muted"><?= e($p['description']) ?></p>
						<p class="article-prix"><?= ariary($p['prix']) ?></p>
					</div>
					<div class="panier-quantite">
						<form method="POST" action="/panier/modifier">
							<?= champCsrf() ?>
							<input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
							<label class="sr-only" for="quantite-<?= (int)$p['id'] ?>">Quantité</label>
							<input type="number" id="quantite-<?= (int)$p['id'] ?>" name="quantite" value="<?= (int)$p['quantite_panier'] ?>" min="1" max="<?= (int)$p['stock'] ?>" class="quantite-input">
							<button type="submit" class="bouton petit">Modifier</button>
						</form>
						<p class="muted petit">Sous-total : <strong><?= ariary($p['sous_total']) ?></strong></p>
					</div>
					<form method="POST" action="/panier/supprimer" class="panier-supprimer">
						<?= champCsrf() ?>
						<input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
						<button type="submit" class="bouton danger petit"><?= icone('croix') ?> Supprimer</button>
					</form>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="panier-recap">
			<h3>Récapitulatif</h3>
			<p class="panier-total">Total : <strong><?= ariary($total) ?></strong></p>
			<?php if (estClientConnecte()): ?>
				<a class="bouton accent" href="/panier/checkout">Passer la commande</a>
			<?php else: ?>
				<a class="bouton accent" href="/client/connexion?retour=<?= e(urlencode('/panier/checkout')) ?>">Se connecter pour commander</a>
				<p class="muted petit" style="text-align: center; margin-top: var(--e2);">Pas encore de compte ? <a href="/client/inscription">Créez-en un</a> : votre panier est conservé.</p>
			<?php endif; ?>
			<form method="POST" action="/panier/vider">
				<?= champCsrf() ?>
				<button type="submit" class="bouton danger">Vider le panier</button>
			</form>
		</div>
	</div>
</section>
