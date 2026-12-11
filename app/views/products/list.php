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
		'stock'     => $filtres['stock_bas'] ? 'bas' : '',
		'tri'       => $tri,
		'ordre'     => $ordre,
		'page'      => $page,
	],
	$changements
), fn($v) => $v !== '' && $v !== null));
?>
<div class="barre-actions">
	<h1><?= e(t('menu.articles')) ?> <span class="badge"><?= (int)$total ?></span></h1>
	<?php if ($peutGerer): ?>
		<a class="bouton" href="/articles/nouveau">+ <?= e(t('titre.nouvel_article')) ?></a>
	<?php endif; ?>
</div>

<form method="GET" action="/articles" class="filtres" role="search">
	<label class="sr-only" for="q">Rechercher un article</label>
	<input type="search" id="q" name="q" data-recherche-auto autocomplete="off" value="<?= e($filtres['q']) ?>" placeholder="Rechercher (nom, description)…">

	<label class="sr-only" for="categorie">Catégorie</label>
	<select id="categorie" name="categorie">
		<option value="">Toutes les catégories</option>
		<?php foreach ($categories as $c): ?>
			<option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filtres['categorie'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
		<?php endforeach; ?>
	</select>

	<label class="case">
		<input type="checkbox" name="stock" value="bas" <?= $filtres['stock_bas'] ? 'checked' : '' ?>>
		Stock bas
	</label>
	<input type="hidden" name="tri" value="<?= e($tri) ?>">
	<input type="hidden" name="ordre" value="<?= e($ordre) ?>">
	<button type="submit" class="bouton secondaire"><?= e(t('bouton.filtrer')) ?></button>
	<?php if ($filtresActifs): ?>
		<a class="lien" href="/articles"><?= e(t('bouton.reinitialiser')) ?></a>
	<?php endif; ?>
</form>

<?php if (empty($articles)): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true"><?= icone('colis') ?></p>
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
					<?php $bas = (int)$a['stock'] <= ProductModel::seuil($a); ?>
					<tr>
						<td><a href="/articles/<?= (int)$a['id'] ?>"><img class="vignette" src="<?= e(imageArticle($a)) ?>" alt="" width="48" height="48" loading="lazy"><?= e($a['nom']) ?></a></td>
						<td><?= e($a['categorie']) ?></td>
						<td class="nombre"><?= ariary($a['prix']) ?></td>
						<td class="nombre"><?= (int)$a['stock'] ?></td>
						<td>
							<?php if ((int)$a['stock'] === 0): ?>
								<span class="etiquette etiquette-danger"><?= icone('croix') ?> Épuisé</span>
							<?php elseif ($bas): ?>
								<span class="etiquette etiquette-alerte"><?= icone('alerte') ?> Stock bas</span>
							<?php elseif (!(int)$a['disponible']): ?>
								<span class="etiquette">Retiré de la vente</span>
							<?php else: ?>
								<span class="etiquette etiquette-ok"><?= icone('valide') ?> En stock</span>
							<?php endif; ?>
						</td>
						<td class="actions">
							<a href="/articles/<?= (int)$a['id'] ?>"><?= e(t('bouton.voir')) ?></a>
							<?php if ($peutGerer): ?>
								<a href="/articles/<?= (int)$a['id'] ?>/modifier"><?= e(t('bouton.modifier')) ?></a>
								<a class="danger" href="/articles/<?= (int)$a['id'] ?>/supprimer"><?= e(t('bouton.supprimer')) ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'article(s)', '') ?>
<?php endif; ?>
