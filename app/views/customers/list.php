<?php
/** @var array $clients @var int $total @var int $pages @var int $page @var string $recherche @var string $tri @var string $ordre @var string $activite @var array $user */
$colonnes = [
	'nom'        => 'Nom',
	'prenom'     => 'Prénom',
	'telephone'  => 'Téléphone',
	'email'      => 'E-mail',
	'created_at' => 'Client depuis',
];
$peutSupprimer = peut('clients.supprimer', $user);
$filtresActifs = $recherche !== '' || $activite !== '';
// Construit l'adresse de la liste en conservant tous les filtres courants
$url = fn(array $changements) => '/clients?' . http_build_query(array_filter(array_merge(
	['q' => $recherche, 'activite' => $activite, 'tri' => $tri, 'ordre' => $ordre, 'page' => $page],
	$changements
), fn($v) => $v !== '' && $v !== null));
?>
<div class="barre-actions">
	<h1>Clients <span class="badge"><?= (int)$total ?></span></h1>
	<?php if (peut('clients.creer', $user)): ?>
		<a class="bouton" href="/clients/nouveau">+ Nouveau client</a>
	<?php endif; ?>
</div>

<form method="GET" action="/clients" class="filtres" role="search">
	<label class="sr-only" for="q">Rechercher un client</label>
	<input type="search" id="q" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher (nom, prénom, téléphone)…">
	<label for="activite" class="sr-only">Activité</label>
	<select id="activite" name="activite">
		<option value="">Tous les clients</option>
		<option value="actifs" <?= $activite === 'actifs' ? 'selected' : '' ?>>Achat ces 30 derniers jours</option>
		<option value="inactifs" <?= $activite === 'inactifs' ? 'selected' : '' ?>>Aucun achat depuis 30 jours</option>
	</select>
	<input type="hidden" name="tri" value="<?= e($tri) ?>">
	<input type="hidden" name="ordre" value="<?= e($ordre) ?>">
	<button type="submit" class="bouton secondaire">Filtrer</button>
	<?php if ($filtresActifs): ?>
		<a class="lien" href="/clients">Réinitialiser les filtres</a>
	<?php endif; ?>
</form>

<?php if (empty($clients)): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true">🐾</p>
		<?php if ($filtresActifs): ?>
			<p><strong>Aucun client ne correspond à ces filtres<?= $recherche !== '' ? ' (« ' . e($recherche) . ' »)' : '' ?>.</strong></p>
			<p class="muted">Vérifiez l'orthographe ou élargissez la recherche.</p>
			<a class="bouton secondaire" href="/clients">Voir tous les clients</a>
		<?php else: ?>
			<p><strong>Aucun client pour l'instant.</strong></p>
			<p class="muted">Ajoutez le premier client pour pouvoir enregistrer une vente.</p>
			<?php if (peut('clients.creer', $user)): ?><a class="bouton" href="/clients/nouveau">Créer le premier client</a><?php endif; ?>
		<?php endif; ?>
	</div>
<?php else: ?>
	<div class="carte tableau-conteneur">
		<table class="tableau">
			<caption class="sr-only">Liste des clients, triée par <?= e($colonnes[$tri] ?? 'Nom') ?></caption>
			<thead>
				<tr>
					<?php foreach ($colonnes as $cle => $libelle): ?>
						<?php $nouvelOrdre = ($tri === $cle && $ordre === 'ASC') ? 'DESC' : 'ASC'; ?>
						<th <?= $tri === $cle ? 'aria-sort="' . ($ordre === 'ASC' ? 'ascending' : 'descending') . '"' : '' ?>>
							<a class="tri <?= $tri === $cle ? 'tri-actif' : '' ?>" href="<?= e($url(['tri' => $cle, 'ordre' => $nouvelOrdre, 'page' => 1])) ?>">
								<?= e($libelle) ?><?= $tri === $cle ? ($ordre === 'ASC' ? ' ▲' : ' ▼') : '' ?>
							</a>
						</th>
					<?php endforeach; ?>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($clients as $c): ?>
					<tr>
						<td><a href="/clients/<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></a></td>
						<td><?= e($c['prenom']) ?></td>
						<td><?= e($c['telephone']) ?></td>
						<td><?= e($c['email']) ?></td>
						<td><?= e(dateFr($c['created_at'])) ?></td>
						<td class="actions">
							<a href="/clients/<?= (int)$c['id'] ?>">Voir</a>
							<?php if (peut('clients.modifier', $user)): ?>
								<a href="/clients/<?= (int)$c['id'] ?>/modifier">Modifier</a>
							<?php endif; ?>
							<?php if ($peutSupprimer): ?>
								<a class="danger" href="/clients/<?= (int)$c['id'] ?>/supprimer">Supprimer</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ($pages > 1): ?>
		<nav class="pagination" aria-label="Pagination">
			<?php for ($p = 1; $p <= $pages; $p++): ?>
				<a class="page <?= $p === $page ? 'page-active' : '' ?>" href="<?= e($url(['page' => $p])) ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
			<?php endfor; ?>
			<span class="muted">Page <?= (int)$page ?> / <?= (int)$pages ?> — <?= (int)$total ?> client(s)</span>
		</nav>
	<?php endif; ?>
<?php endif; ?>
