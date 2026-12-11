<?php
/** @var array $categorie @var int $nbArticles */
?>
<?= filAriane(['Catégories' => '/categories', 'Supprimer « ' . $categorie['nom'] . ' »' => null]) ?>
<div class="carte carte-alerte">
	<h1>Supprimer la catégorie « <?= e($categorie['nom']) ?> »</h1>
	<?php if ($nbArticles > 0): ?>
		<p><strong><?= icone('alerte') ?> Suppression impossible pour l'instant :</strong> <?= (int)$nbArticles ?> article(s) (y compris dans la corbeille) sont rattachés à cette catégorie.</p>
		<p class="muted">Pour éviter des articles sans catégorie, déplacez-les d'abord vers une autre catégorie.</p>
		<a class="bouton secondaire" href="/articles?categorie=<?= (int)$categorie['id'] ?>">Voir ces articles</a>
		<a class="lien" href="/categories">← Retour aux catégories</a>
	<?php else: ?>
		<p>Cette catégorie ne contient aucun article. Elle sera supprimée définitivement.</p>
		<form method="POST" action="/categories/<?= (int)$categorie['id'] ?>/supprimer" class="formulaire">
			<?= champCsrf() ?>
			<div class="actions-formulaire">
				<button type="submit" class="bouton danger"><?= e(t('bouton.oui_supprimer')) ?></button>
				<a class="bouton secondaire" href="/categories"><?= e(t('bouton.annuler')) ?></a>
			</div>
		</form>
	<?php endif; ?>
</div>
