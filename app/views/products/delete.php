<?php
/** @var array $article @var int $nbVentes */
?>
<?= filAriane(['Articles' => '/articles', $article['nom'] => '/articles/' . (int)$article['id'], 'Supprimer' => null]) ?>
<div class="carte carte-alerte">
	<h1><?= e(t('titre.confirmer_suppression')) ?></h1>
	<p>Voulez-vous vraiment supprimer l'article <strong><?= e($article['nom']) ?></strong> (<?= e($article['categorie']) ?>, stock : <?= (int)$article['stock'] ?>) ?</p>
	<p class="muted">L'article est placé dans la corbeille (suppression logique) : il disparaît du catalogue mais peut être restauré.
	<?php if ($nbVentes > 0): ?>Il figure dans <strong><?= (int)$nbVentes ?> ligne(s) de vente</strong>, qui restent intactes.<?php endif; ?></p>

	<form method="POST" action="/articles/<?= (int)$article['id'] ?>/supprimer" class="formulaire">
		<?= champCsrf() ?>
		<div class="actions-formulaire">
			<button type="submit" class="bouton danger"><?= e(t('bouton.oui_supprimer')) ?></button>
			<a class="bouton secondaire" href="/articles/<?= (int)$article['id'] ?>"><?= e(t('bouton.annuler')) ?></a>
		</div>
	</form>
</div>
