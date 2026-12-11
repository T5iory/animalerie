<?php
/** @var array $produits @var float $total @var array $client */
?>
<section class="section">
	<h2>Validation de commande</h2>

	<div class="checkout">
		<div class="checkout-articles">
			<h3>Articles</h3>
			<div class="carte slide-up">
				<ul class="liste-articles">
					<?php foreach ($produits as $p): ?>
						<li>
							<span><?= e($p['nom']) ?> × <?= (int)$p['quantite_panier'] ?></span>
							<span><?= ariary($p['sous_total']) ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="checkout-total">Total : <strong><?= ariary($total) ?></strong></p>
			</div>
		</div>

		<div class="checkout-form">
			<h3>Informations de livraison</h3>
			<div class="carte slide-up">
				<p><strong><?= e($client['prenom']) ?> <?= e($client['nom']) ?></strong></p>
				<p><?= e($client['telephone']) ?></p>
				<?php if ($client['email']): ?>
					<p><?= e($client['email']) ?></p>
				<?php endif; ?>
				<?php if ($client['adresse']): ?>
					<p><?= e($client['adresse']) ?></p>
				<?php endif; ?>
				<p class="muted petit"><?= icone('valide') ?> Connecté en tant que client</p>
			</div>
			<form method="POST" action="/panier/valider" style="margin-top: var(--e4);">
				<?= champCsrf() ?>
				<?= champEnvoiUnique() ?>
				<button type="submit" class="bouton accent">Confirmer la commande</button>
			</form>
			<a class="lien" href="/panier">← Retour au panier</a>
		</div>
	</div>
</section>
