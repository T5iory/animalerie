<?php
/** @var array $client @var array $ventes @var array $user @var string $urlListe */
$peutSupprimer = peut('clients.supprimer', $user);
?>
<?= filAriane(['Clients' => $urlListe, $client['prenom'] . ' ' . $client['nom'] => null]) ?>
<div class="barre-actions">
	<h1><?= e($client['prenom'] . ' ' . $client['nom']) ?></h1>
	<div>
		<?php if (peut('ventes.creer', $user)): ?>
			<a class="bouton" href="/ventes/nouvelle?client=<?= (int)$client['id'] ?>">+ <?= e(t('titre.nouvelle_vente')) ?></a>
		<?php endif; ?>
		<?php if (peut('clients.modifier', $user)): ?>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>/modifier"><?= e(t('bouton.modifier')) ?></a>
		<?php endif; ?>
		<?php if (peut('clients.mot_de_passe', $user) && trim((string)$client['email']) !== ''): ?>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>/mot-de-passe">Mot de passe</a>
		<?php endif; ?>
		<?php if ($peutSupprimer): ?>
			<a class="bouton danger" href="/clients/<?= (int)$client['id'] ?>/supprimer"><?= e(t('bouton.supprimer')) ?></a>
		<?php endif; ?>
		<a class="lien" href="<?= e($urlListe) ?>">← <?= e(t('bouton.retour_liste')) ?></a>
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
					<span class="etiquette etiquette-ok"><?= icone('valide') ?> Oui</span>
				<?php else: ?>
					<span class="etiquette">Non</span>
				<?php endif; ?>
			</dd>
		</dl>
	</div>

	<div class="carte">
		<h2>Ventes (<?= (int)$ventes['total'] ?>)</h2>
		<?php if (empty($ventes['ventes'])): ?>
			<p class="muted">Ce client n'a encore aucune vente.</p>
		<?php else: ?>
			<div class="tableau-conteneur"><table class="tableau">
				<thead>
					<tr><th>N°</th><th>Date</th><th>Statut</th><th>Articles</th><th class="nombre">Total</th><th>Vendeur</th></tr>
				</thead>
				<tbody>
					<?php foreach ($ventes['ventes'] as $v): ?>
						<tr>
							<td><a href="/ventes/<?= (int)$v['id'] ?>">#<?= (int)$v['id'] ?></a></td>
							<td><?= e(dateFr($v['created_at'], true)) ?></td>
							<td><?= e(STATUTS_VENTE[$v['statut']] ?? $v['statut']) ?></td>
							<td>
								<?php foreach ($v['lignes'] as $l): ?>
									<?= (int)$l['quantite'] ?> × <?= e($l['produit']) ?> <span class="muted petit">(<?= ariary($l['prix_unitaire']) ?>)</span><br>
								<?php endforeach; ?>
							</td>
							<td class="nombre"><?= ariary($v['total']) ?></td>
							<td><?= $v['vendeur'] !== null ? e($v['vendeur']) : '<span class="muted">En ligne</span>' ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
			<?= pagination($ventes, 'page', 'vente(s)') ?>
		<?php endif; ?>
	</div>
</div>
