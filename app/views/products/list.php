<?php
/** @var array $articles @var int $total @var int $pages @var int $page @var array $filtres @var string $tri @var string $ordre @var array $categories @var array $user */
use app\models\ProductModel;

$colonnes = ['nom' => 'Article', 'categorie' => 'Catégorie', 'prix' => 'Prix', 'stock' => 'Stock'];
$filtresActifs = $filtres['q'] !== '' || $filtres['categorie'] > 0 || $filtres['stock_bas'];
$peutGerer = peut('articles.gerer', $user);
$url = fn(array $changements) => '/articles?' . http_build_query(array_filter(array_merge(
	[
		'q'         => $filtres['q'],
		'categorie' => $filtres['categorie'] ?: '',
		'stock_bas' => $filtres['stock_bas'] ? '1' : '',
		'tri'       => $tri,
		'ordre'     => $ordre,
		'page'      => $page,
	],
	$changements
), fn($v) => $v !== '' && $v !== null));
?>
<div class="barre-actions">
	<h1>Articles <span class="badge"><?= (int)$total ?></span></h1>
	<?php if ($peutGerer): ?>
		<a class="bouton" href="/articles/nouveau">+ Nouvel article</a>
	<?php endif; ?>
</div>

<form method="GET" action="/articles" class="filtres" role="search">
	<label class="sr-only" for="q">Rechercher un article</label>
	<input type="search" id="q" name="q" value="<?= e($filtres['q']) ?>" placeholder="Rechercher (nom, description)…">

	<label class="sr-only" for="categorie">Catégorie</label>
	<select id="categorie" name="categorie">
		<option value="">Toutes les catégories</option>
		<?php foreach ($categories as $c): ?>
			<option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filtres['categorie'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
		<?php endforeach; ?>
	</select>

	<label class="case">
		<input type="checkbox" name="stock_bas" value="1" <?= $filtres['stock_bas'] ? 'checked' : '' ?>>
		Stock bas (≤ <?= ProductModel::SEUIL_STOCK_BAS ?>)
	</label>
	<input type="hidden" name="tri" value="<?= e($tri) ?>">
	<input type="hidden" name="ordre" value="<?= e($ordre) ?>">
	<button type="submit" class="bouton secondaire">Filtrer</button>
	<?php if ($filtresActifs): ?>
		<a class="lien" href="/articles">Réinitialiser les filtres</a>
	<?php endif; ?>
</form>

<?php if (empty($articles)): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true">📦</p>
		<?php if ($filtresActifs): ?>
			<p><strong>Aucun article ne correspond à ces filtres.</strong></p>
			<p class="muted">Retirez un filtre ou changez la recherche.</p>
			<a class="bouton secondaire" href="/articles">Voir tout le catalogue</a>
		<?php else: ?>
			<p><strong>Le catalogue est vide.</strong></p>
			<?php if ($peutGerer): ?><a class="bouton" href="/articles/nouveau">Ajouter le premier article</a><?php endif; ?>
		<?php endif; ?>
	</div>
<?php else: ?>
	<div class="carte tableau-conteneur">
		<table class="tableau">
			<caption class="sr-only">Liste des articles</caption>
			<thead>
				<tr>
					<?php foreach ($colonnes as $cle => $libelle): ?>
						<?php $nouvelOrdre = ($tri === $cle && $ordre === 'ASC') ? 'DESC' : 'ASC'; ?>
						<th class="<?= in_array($cle, ['prix', 'stock'], true) ? 'nombre' : '' ?>" <?= $tri === $cle ? 'aria-sort="' . ($ordre === 'ASC' ? 'ascending' : 'descending') . '"' : '' ?>>
							<a class="tri <?= $tri === $cle ? 'tri-actif' : '' ?>" href="<?= e($url(['tri' => $cle, 'ordre' => $nouvelOrdre, 'page' => 1])) ?>">
								<?= e($libelle) ?><?= $tri === $cle ? ($ordre === 'ASC' ? ' ▲' : ' ▼') : '' ?>
							</a>
						</th>
					<?php endforeach; ?>
					<th>État</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($articles as $a): ?>
					<?php $bas = (int)$a['stock'] <= ProductModel::SEUIL_STOCK_BAS; ?>
					<tr>
						<td><a href="/articles/<?= (int)$a['id'] ?>"><img class="vignette" src="<?= e(imageArticle($a)) ?>" alt="" width="48" height="48" loading="lazy"><?= e($a['nom']) ?></a></td>
						<td><?= e($a['categorie']) ?></td>
						<td class="nombre"><?= ariary($a['prix']) ?></td>
						<td class="nombre"><?= (int)$a['stock'] ?></td>
						<td>
							<?php if ((int)$a['stock'] === 0): ?>
								<span class="etiquette etiquette-danger">✖ Épuisé</span>
							<?php elseif ($bas): ?>
								<span class="etiquette etiquette-alerte">⚠ Stock bas</span>
							<?php elseif (!(int)$a['disponible']): ?>
								<span class="etiquette">Retiré de la vente</span>
							<?php else: ?>
								<span class="etiquette etiquette-ok">✔ En stock</span>
							<?php endif; ?>
						</td>
						<td class="actions">
							<a href="/articles/<?= (int)$a['id'] ?>">Voir</a>
							<?php if ($peutGerer): ?>
								<a href="/articles/<?= (int)$a['id'] ?>/modifier">Modifier</a>
								<a class="danger" href="/articles/<?= (int)$a['id'] ?>/supprimer">Supprimer</a>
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
			<span class="muted">Page <?= (int)$page ?> / <?= (int)$pages ?> — <?= (int)$total ?> article(s)</span>
		</nav>
	<?php endif; ?>
<?php endif; ?>
