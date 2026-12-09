<?php
/** @var string $type @var int $id @var string $libelle @var int $nbVentes */
$action = '/corbeille/' . $type . '/' . $id . '/supprimer-definitivement';
?>
<?= filAriane(['Corbeille' => '/corbeille', 'Supprimer définitivement' => null]) ?>

<div class="carte carte-formulaire">
	<h1>Supprimer définitivement « <?= e($libelle) ?> » ?</h1>

	<?php if ($nbVentes > 0): ?>
		<div class="message message-alerte" role="alert">
			⚠ Suppression impossible : cet élément figure dans <?= $nbVentes ?> vente(s).
			Il reste dans la corbeille pour que l'historique des ventes garde son client et ses articles.
		</div>
		<div class="actions-formulaire">
			<a class="bouton secondaire" href="/corbeille">← Retour à la corbeille</a>
		</div>
	<?php else: ?>
		<p>Aucune vente n'est rattachée à cet élément. La ligne sera <strong>effacée de la base</strong> : cette action ne peut pas être annulée.</p>
		<form method="POST" action="<?= e($action) ?>" class="actions-formulaire">
			<?= champCsrf() ?>
			<button type="submit" class="bouton danger" data-chargement="Suppression…">✖ Supprimer définitivement</button>
			<a class="bouton secondaire" href="/corbeille">Annuler</a>
		</form>
	<?php endif; ?>
</div>
