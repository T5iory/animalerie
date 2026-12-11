<?php
/** @var string $type @var int $id @var string $libelle @var int $nbVentes @var array<string,string> $pertes */
$action = '/corbeille/' . $type . '/' . $id . '/supprimer-definitivement';
?>
<?= filAriane(['Corbeille' => '/corbeille', 'Supprimer définitivement' => null]) ?>

<div class="carte carte-formulaire">
	<h1>Supprimer définitivement « <?= e($libelle) ?> » ?</h1>

	<?php if ($nbVentes > 0): ?>
		<div class="message message-alerte" role="alert">
			<?= icone('alerte') ?> Suppression impossible : cet élément figure dans <?= $nbVentes ?> vente(s).
			Il reste dans la corbeille pour que l'historique des ventes garde son client et ses articles.
		</div>
		<div class="actions-formulaire">
			<a class="bouton secondaire" href="/corbeille">← <?= e(t('bouton.retour_corbeille')) ?></a>
		</div>
	<?php else: ?>
		<p>Aucune vente n'est rattachée à cet élément. La ligne sera <strong>effacée de la base</strong> : cette action ne peut pas être annulée.</p>
		<p><strong>Seront perdus :</strong></p>
		<dl class="details">
			<?php foreach ($pertes as $champ => $valeur): ?>
				<dt><?= e($champ) ?></dt><dd><?= e($valeur) ?></dd>
			<?php endforeach; ?>
		</dl>
		<form method="POST" action="<?= e($action) ?>" class="actions-formulaire">
			<?= champCsrf() ?>
			<button type="submit" class="bouton danger" data-chargement="<?= e(t('bouton.suppression')) ?>"><?= icone('croix') ?> <?= e(t('bouton.supprimer_definitivement')) ?></button>
			<a class="bouton secondaire" href="/corbeille"><?= e(t('bouton.annuler')) ?></a>
		</form>
	<?php endif; ?>
</div>
