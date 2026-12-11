<?php
/** @var array $lignes @var int $total @var int $pages @var int $page @var array $filtres @var array $utilisateurs */
$filtresActifs = array_filter($filtres) !== [];
$cibles = ['client' => 'Client', 'article' => 'Article', 'categorie' => 'Catégorie', 'vente' => 'Vente', 'compte' => 'Compte'];
// Détails enregistrés en JSON : affichés « clé : valeur », sans accolades ni guillemets
$details = function (?string $json): string {
	$donnees = json_decode((string)$json, true);
	if (!is_array($donnees)) {
		return (string)$json;
	}
	$morceaux = [];
	foreach ($donnees as $cle => $valeur) {
		$morceaux[] = str_replace('_', ' ', (string)$cle) . ' : ' . (is_scalar($valeur) ? $valeur : json_encode($valeur, JSON_UNESCAPED_UNICODE));
	}
	return implode(' · ', $morceaux);
};
?>
<div class="barre-actions">
	<h1><?= e(t('titre.journal')) ?> <span class="badge"><?= (int)$total ?></span></h1>
</div>
<p class="muted petit">Qui a fait quoi, et quand. Les mots de passe et les jetons n'y sont jamais enregistrés.</p>

<form method="GET" action="/admin/journal" class="filtres" role="search">
	<label class="sr-only" for="action">Action</label>
	<select id="action" name="action">
		<option value="">Toutes les actions</option>
		<?php foreach (ACTIONS_JOURNAL as $cle => $libelle): ?>
			<option value="<?= e($cle) ?>" <?= $filtres['action'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
		<?php endforeach; ?>
	</select>
	<label class="sr-only" for="utilisateur">Utilisateur</label>
	<select id="utilisateur" name="utilisateur">
		<option value="">Tous les utilisateurs</option>
		<?php foreach ($utilisateurs as $u): ?>
			<option value="<?= (int)$u['id'] ?>" <?= $filtres['utilisateur'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nom']) ?> (<?= e($u['email']) ?>)</option>
		<?php endforeach; ?>
	</select>
	<label for="du">Du</label>
	<input type="date" id="du" name="du" value="<?= e($filtres['du']) ?>">
	<label for="au">au</label>
	<input type="date" id="au" name="au" value="<?= e($filtres['au']) ?>">
	<button type="submit" class="bouton secondaire"><?= e(t('bouton.filtrer')) ?></button>
	<?php if ($filtresActifs): ?>
		<a class="lien" href="/admin/journal"><?= e(t('bouton.reinitialiser')) ?></a>
	<?php endif; ?>
</form>

<?php if ($lignes === []): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true"><?= icone('liste') ?></p>
		<?php if ($filtresActifs): ?>
			<p><strong>Aucune action ne correspond à ces filtres.</strong></p>
			<a class="bouton secondaire" href="/admin/journal">Voir tout le journal</a>
		<?php else: ?>
			<p><strong>Aucune action enregistrée pour l'instant.</strong></p>
		<?php endif; ?>
	</div>
<?php else: ?>
	<div class="carte tableau-conteneur">
		<table class="tableau">
			<caption class="sr-only">Actions sensibles, de la plus récente à la plus ancienne</caption>
			<thead>
				<tr><th>Date</th><th>Action</th><th>Utilisateur</th><th>Cible</th><th>Détails</th><th>Adresse IP</th></tr>
			</thead>
			<tbody>
				<?php foreach ($lignes as $l): ?>
					<tr>
						<td><?= e(dateFr($l['created_at'], true)) ?></td>
						<td><?= e(ACTIONS_JOURNAL[$l['action']] ?? $l['action']) ?></td>
						<td><?= $l['utilisateur'] !== null ? e($l['utilisateur']) : '<span class="muted">Non connecté</span>' ?></td>
						<td><?= $l['cible_type'] !== null ? e($cibles[$l['cible_type']] ?? $l['cible_type']) . ($l['cible_id'] !== null ? ' n° ' . (int)$l['cible_id'] : '') : '—' ?></td>
						<td><?= e($details($l['details'])) ?></td>
						<td><?= e($l['ip']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'action(s)') ?>
<?php endif; ?>
