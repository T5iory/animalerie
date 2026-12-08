<?php
/** @var array $client @var array $ventes @var array $user @var string $urlListe */
$peutSupprimer = peut('clients.supprimer', $user);
$statuts = ['en_cours' => 'En cours', 'payee' => 'Payée', 'annulee' => 'Annulée'];
?>
<div class="barre-actions">
	<h1><?= e($client['prenom'] . ' ' . $client['nom']) ?></h1>
	<div>
		<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>/modifier">Modifier</a>
		<?php if (peut('clients.modifier', $user)): ?>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>/mot-de-passe">Mot de passe</a>
		<?php endif; ?>
		<?php if ($peutSupprimer): ?>
			<a class="bouton danger" href="/clients/<?= (int)$client['id'] ?>/supprimer">Supprimer</a>
		<?php endif; ?>
		<a class="lien" href="<?= e($urlListe) ?>">← Retour à la liste</a>
	</div>
</div>

<div class="grille-2">
	<div class="carte">
		<h2>Informations</h2>
		<dl class="details">
			<dt>Nom</dt><dd><?= e($client['nom']) ?></dd>
			<dt>Prénom</dt><dd><?= e($client['prenom']) ?></dd>
			<dt>Téléphone</dt><dd><?= e($client['telephone']) ?></dd>
			<dt>E-mail</dt><dd><?= e($client['email']) ?></dd>
			<dt>Adresse</dt><dd><?= e($client['adresse']) ?></dd>
			<dt>Client depuis</dt><dd><?= e(dateFr($client['created_at'])) ?></dd>
			<dt>Accès web</dt>
			<dd>
				<?php if (!empty($client['password_hash'])): ?>
					<span class="etiquette etiquette-ok">✔ Oui</span>
				<?php else: ?>
					<span class="etiquette">Non</span>
				<?php endif; ?>
			</dd>
		</dl>
	</div>

	<div class="carte">
		<h2>Ventes (<?= count($ventes) ?>)</h2>
		<?php if (empty($ventes)): ?>
			<p class="muted">Aucune vente pour ce client.</p>
		<?php else: ?>
			<table class="tableau">
				<thead>
					<tr><th>Date</th><th>Statut</th><th class="nombre">Total</th><th>Vendeur</th></tr>
				</thead>
				<tbody>
					<?php foreach ($ventes as $v): ?>
						<tr>
							<td><?= e(dateFr($v['created_at'], true)) ?></td>
							<td><?= e($statuts[$v['statut']] ?? $v['statut']) ?></td>
							<td class="nombre"><?= ariary($v['total']) ?></td>
							<td><?= e($v['vendeur']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
</div>
