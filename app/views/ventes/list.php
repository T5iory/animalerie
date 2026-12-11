<?php
/** @var array $ventes @var int $total @var float $ca_payees @var int $pages @var int $page @var array $filtres @var array $user @var string $tri @var string $ordre */
$filtresActifs = array_filter($filtres) !== [];
$url = fn(array $changements) => '/ventes?' . http_build_query(array_filter(array_merge(
	$filtres + ['tri' => $tri, 'ordre' => $ordre, 'page' => $page],
	$changements
), fn($v) => $v !== '' && $v !== null));
?>
<div class="barre-actions">
	<h1><?= e(t('menu.ventes')) ?> <span class="badge"><?= (int)$total ?></span></h1>
	<?php if (peut('ventes.creer', $user)): ?>
		<a class="bouton" href="/ventes/nouvelle">+ <?= e(t('titre.nouvelle_vente')) ?></a>
	<?php endif; ?>
</div>

<form method="GET" action="/ventes" class="filtres" role="search">
	<label class="sr-only" for="q">Client</label>
	<input type="search" id="q" name="q" data-recherche-auto autocomplete="off" value="<?= e($filtres['q']) ?>" placeholder="Client (nom, téléphone)…">
	<label for="statut" class="sr-only">Statut</label>
	<select id="statut" name="statut">
		<option value="">Tous les statuts</option>
		<?php foreach (STATUTS_VENTE as $cle => $libelle): ?>
			<option value="<?= e($cle) ?>" <?= $filtres['statut'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
		<?php endforeach; ?>
	</select>
	<label for="du">Du</label>
	<input type="date" id="du" name="du" value="<?= e($filtres['du']) ?>">
	<label for="au">au</label>
	<input type="date" id="au" name="au" value="<?= e($filtres['au']) ?>">
	<input type="hidden" name="tri" value="<?= e($tri) ?>">
	<input type="hidden" name="ordre" value="<?= e($ordre) ?>">
	<button type="submit" class="bouton secondaire"><?= e(t('bouton.filtrer')) ?></button>
	<?php if ($filtresActifs): ?>
		<a class="lien" href="/ventes"><?= e(t('bouton.reinitialiser')) ?></a>
	<?php endif; ?>
</form>

<?php if (empty($ventes)): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true"><?= icone('recu') ?></p>
		<?php if ($filtresActifs): ?>
			<p><strong>Aucune vente ne correspond à ces filtres.</strong></p>
			<a class="bouton secondaire" href="/ventes">Voir toutes les ventes</a>
		<?php else: ?>
			<p><strong>Aucune vente enregistrée pour l'instant.</strong></p>
			<?php if (peut('ventes.creer', $user)): ?><a class="bouton" href="/ventes/nouvelle">Enregistrer la première vente</a><?php endif; ?>
		<?php endif; ?>
	</div>
<?php else: ?>
	<p class="muted petit">Chiffre d'affaires de la sélection (ventes payées uniquement, toutes pages) : <strong><?= ariary($ca_payees) ?></strong></p>
	<div class="carte tableau-conteneur">
		<table class="tableau">
			<caption class="sr-only">Liste des ventes</caption>
			<thead>
				<tr>
					<th><a href="<?= e($url(['tri'=>'id','ordre'=>$tri==='id' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">N°<?= $tri==='id'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
					<th><a href="<?= e($url(['tri'=>'date','ordre'=>$tri==='date' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">Date<?= $tri==='date'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
					<th><a href="<?= e($url(['tri'=>'client','ordre'=>$tri==='client' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">Client<?= $tri==='client'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
					<th><a href="<?= e($url(['tri'=>'statut','ordre'=>$tri==='statut' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">Statut<?= $tri==='statut'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
					<th class="nombre"><a href="<?= e($url(['tri'=>'total','ordre'=>$tri==='total' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">Total<?= $tri==='total'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
					<th><a href="<?= e($url(['tri'=>'vendeur','ordre'=>$tri==='vendeur' && $ordre==='ASC'?'DESC':'ASC','page'=>1])) ?>">Vendeur<?= $tri==='vendeur'?($ordre==='ASC'?' ▲':' ▼'):'' ?></a></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($ventes as $v): ?>
					<tr>
						<td><a href="/ventes/<?= (int)$v['id'] ?>">#<?= (int)$v['id'] ?></a></td>
						<td><?= e(dateFr($v['created_at'], true)) ?></td>
						<td><?= e($v['client']) ?></td>
						<td><span class="etiquette <?= $v['statut'] === 'payee' ? 'etiquette-ok' : ($v['statut'] === 'annulee' ? 'etiquette-danger' : 'etiquette-alerte') ?>"><?= e(STATUTS_VENTE[$v['statut']] ?? $v['statut']) ?></span></td>
						<td class="nombre"><?= ariary($v['total']) ?></td>
						<td><?= $v['vendeur'] !== null ? e($v['vendeur']) : '<span class="muted">En ligne</span>' ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'vente(s)', '') ?>
<?php endif; ?>
