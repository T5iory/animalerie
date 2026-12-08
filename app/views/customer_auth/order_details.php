<?php
/** @var array $client @var array $details */
$commande = $details['commande'];
$lignes = $details['lignes'];
?>
<section class="section">
	<a class="lien" href="/client/mon-compte">← Retour à mon compte</a>

	<div class="commande-details">
		<div class="carte">
			<h2>Commande #<?= (int)$commande['id'] ?></h2>
			<p><strong>Date :</strong> <?= dateFr($commande['created_at'], true) ?></p>
			<p><strong>Statut :</strong> <?= e($commande['statut']) ?></p>
			<p><strong>Total :</strong> <?= ariary($commande['total']) ?></p>
		</div>

		<div class="carte">
			<h3>Articles commandés</h3>
			<ul class="liste-articles">
				<?php foreach ($lignes as $l): ?>
					<li>
						<div>
							<p><strong><?= e($l['produit_nom']) ?></strong></p>
							<p class="muted petit"><?= e($l['produit_description']) ?></p>
						</div>
						<div>
							<p class="muted"><?= (int)$l['quantite'] ?> × <?= ariary($l['prix_unitaire']) ?></p>
							<p><strong><?= ariary($l['quantite'] * $l['prix_unitaire']) ?></strong></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
