<?php
/** @var array $categories @var int $page @var int $pages @var int $total @var array $user */
?>
<div class="barre-actions">
	<h1><?= e(t('menu.categories')) ?> <span class="badge"><?= (int)$total ?></span></h1>
	<a class="bouton" href="/categories/nouvelle">+ <?= e(t('titre.nouvelle_categorie')) ?></a>
</div>

<?php if (empty($categories)): ?>
	<div class="carte etat-vide">
		<p><strong>Aucune catégorie.</strong></p>
		<p class="muted">Créez une catégorie avant d'ajouter des articles.</p>
		<a class="bouton" href="/categories/nouvelle">Créer la première catégorie</a>
	</div>
<?php else: ?>
	<div class="carte tableau-conteneur">
		<table class="tableau">
			<thead>
				<tr><th>Catégorie</th><th class="nombre">Articles</th><th class="nombre">Dont stock bas</th><th>Actions</th></tr>
			</thead>
			<tbody>
				<?php foreach ($categories as $c): ?>
					<tr>
						<td><a href="/articles?categorie=<?= (int)$c['id'] ?>"><?= e($c['nom']) ?></a></td>
						<td class="nombre"><?= (int)$c['nb_articles'] ?></td>
						<td class="nombre"><?= (int)$c['nb_stock_bas'] > 0 ? icone('alerte') . ' ' . (int)$c['nb_stock_bas'] : '0' ?></td>
						<td class="actions">
							<a href="/articles?categorie=<?= (int)$c['id'] ?>">Voir les articles</a>
							<a href="/categories/<?= (int)$c['id'] ?>/modifier">Renommer</a>
							<a class="danger" href="/categories/<?= (int)$c['id'] ?>/supprimer"><?= e(t('bouton.supprimer')) ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?= pagination(['page' => $page, 'pages' => $pages, 'total' => $total], 'page', 'catégorie(s)') ?>
<?php endif; ?>
