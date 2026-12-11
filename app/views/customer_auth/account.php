<?php
/** @var array $client @var array $commandes @var int $page @var int $pages @var int $total */
?>
<section class="section">
	<h2>Mon compte</h2>

	<div class="compte-infos">
		<div class="carte slide-up">
			<h3>Mes informations</h3>
			<p><strong>Nom :</strong> <?= e($client['nom']) ?></p>
			<p><strong>Prénom :</strong> <?= e($client['prenom']) ?></p>
			<p><strong>Téléphone :</strong> <?= e($client['telephone']) ?></p>
			<?php if ($client['email']): ?>
				<p><strong>Email :</strong> <?= e($client['email']) ?></p>
			<?php endif; ?>
			<?php if ($client['adresse']): ?>
				<p><strong>Adresse :</strong> <?= e($client['adresse']) ?></p>
			<?php endif; ?>
			<form method="POST" action="/client/deconnexion" style="margin-top: var(--e4);">
				<?= champCsrf() ?>
				<button type="submit" class="bouton danger petit">Se déconnecter</button>
			</form>
		</div>
	</div>

	<div class="compte-commandes">
		<h3>Mes commandes</h3>
		<?php if (empty($commandes)): ?>
			<div class="carte etat-vide slide-up">
				<p class="etat-vide-icone" aria-hidden="true"><?= icone('colis') ?></p>
				<p><strong>Aucune commande</strong></p>
				<p>Vous n'avez pas encore passé de commande.</p>
				<a class="bouton accent" href="/">Voir les articles</a>
			</div>
		<?php else: ?>
			<ul class="liste-commandes">
				<?php foreach ($commandes as $c): ?>
					<li class="carte commande slide-up">
						<div>
							<p><strong>Commande #<?= (int)$c['id'] ?></strong></p>
							<p class="muted petit">Date : <?= dateFr($c['created_at'], true) ?></p>
							<p class="muted petit">Statut : <?= e(STATUTS_VENTE[$c['statut']] ?? $c['statut']) ?></p>
							<p class="muted petit"><?= (int)$c['nombre_articles'] ?> article(s)</p>
						</div>
						<div class="commande-total">
							<p><strong><?= ariary($c['total']) ?></strong></p>
							<a class="bouton petit" href="/client/commande/<?= (int)$c['id'] ?>">Voir détails</a>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'commande(s)') ?>
		<?php endif; ?>
	</div>
</section>
