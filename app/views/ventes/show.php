<?php
/** @var array $vente @var array $transitions @var ?array $historique @var array $user @var string $urlListe */
$classeStatut = ['payee' => 'etiquette-ok', 'annulee' => 'etiquette-danger', 'en_cours' => 'etiquette-alerte'];
$etiquette = fn(string $statut): string => '<span class="etiquette ' . ($classeStatut[$statut] ?? '') . '">' . e(STATUTS_VENTE[$statut] ?? $statut) . '</span>';
$libellesAction = ['payee' => t('bouton.marquer_payee'), 'annulee' => t('bouton.annuler_vente')];
?>
<?= filAriane(['Ventes' => $urlListe, 'Vente n° ' . (int)$vente['id'] => null]) ?>
<div class="barre-actions">
	<h1><?= e(t('titre.vente', ['id' => (int)$vente['id']])) ?></h1>
	<a class="lien" href="<?= e($urlListe) ?>">← Retour aux ventes</a>
</div>

<div class="grille-2">
	<div class="carte">
		<h2>Informations</h2>
		<dl class="details">
			<dt>Date</dt><dd><?= e(dateFr($vente['created_at'], true)) ?></dd>
			<dt>Client</dt><dd><a href="/clients/<?= (int)$vente['customer_id'] ?>"><?= e($vente['client']) ?></a> · <?= e($vente['telephone']) ?></dd>
			<dt>Statut</dt><dd><?= e(STATUTS_VENTE[$vente['statut']] ?? $vente['statut']) ?></dd>
			<dt>Vendeur</dt><dd><?= $vente['vendeur'] !== null ? e($vente['vendeur']) : 'Commande en ligne' ?></dd>
			<dt>Total</dt><dd><strong><?= ariary($vente['total']) ?></strong></dd>
		</dl>

		<?php if ($transitions !== [] && peut('ventes.statut', $user)): ?>
			<div class="groupe-boutons">
				<?php foreach ($transitions as $statut): ?>
					<form method="POST" action="/ventes/<?= (int)$vente['id'] ?>/statut" class="formulaire-inline">
						<?= champCsrf() ?>
						<input type="hidden" name="statut" value="<?= e($statut) ?>">
						<button type="submit" class="bouton <?= $statut === 'annulee' ? 'danger' : 'secondaire' ?>"><?= e($libellesAction[$statut]) ?></button>
					</form>
				<?php endforeach; ?>
			</div>
			<?php if (in_array('annulee', $transitions, true)): ?>
				<p class="muted petit">Annuler remet les articles en stock. Une vente annulée ne peut plus être modifiée.</p>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<div class="carte">
		<h2>Lignes (<?= count($vente['lignes']) ?>)</h2>
		<div class="tableau-conteneur"><table class="tableau">
			<thead><tr><th>Article</th><th class="nombre">Qté</th><th class="nombre">Prix unitaire</th><th class="nombre">Sous-total</th></tr></thead>
			<tbody>
				<?php foreach ($vente['lignes'] as $l): ?>
					<tr>
						<td><?= e($l['produit']) ?></td>
						<td class="nombre"><?= (int)$l['quantite'] ?></td>
						<td class="nombre"><?= ariary($l['prix_unitaire']) ?></td>
						<td class="nombre"><?= ariary($l['quantite'] * $l['prix_unitaire']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot><tr><th colspan="3">Total</th><th class="nombre"><?= ariary($vente['total']) ?></th></tr></tfoot>
		</table></div>
		<p class="muted petit">Prix figés au moment de la vente.</p>
	</div>
</div>

<?php if ($historique !== null): ?>
	<section class="carte">
		<h2>Historique du statut</h2>
		<?php if ($historique === []): ?>
			<p class="muted">Aucun changement enregistré : cette vente est antérieure à la mise en place de l'historique.</p>
		<?php else: ?>
			<ol class="frise">
				<?php foreach ($historique as $h): ?>
					<li>
						<time class="muted petit" datetime="<?= e(str_replace(' ', 'T', $h['created_at'])) ?>"><?= e(dateFr($h['created_at'], true)) ?></time>
						<p>
							<?php if ($h['ancien_statut'] === null): ?>
								Vente créée : <?= $etiquette($h['nouveau_statut']) ?>
							<?php else: ?>
								<?= $etiquette($h['ancien_statut']) ?> <span aria-hidden="true">→</span><span class="sr-only">devient</span> <?= $etiquette($h['nouveau_statut']) ?>
							<?php endif; ?>
						</p>
						<p class="petit">par <?= $h['utilisateur'] !== null ? e($h['utilisateur']) : 'le client en ligne' ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</section>
<?php endif; ?>
