<?php
/** @var array $client @var int $nbVentes @var array $user */
?>
<?= filAriane(['Clients' => '/clients', $client['prenom'] . ' ' . $client['nom'] => '/clients/' . (int)$client['id'], 'Supprimer' => null]) ?>
<div class="carte carte-alerte">
	<h1><?= e(t('titre.confirmer_suppression')) ?></h1>
	<p>Voulez-vous vraiment supprimer le client <strong><?= e($client['prenom'] . ' ' . $client['nom']) ?></strong> ?</p>
	<p class="muted">Le client sera placé dans la corbeille (suppression logique) : il n'apparaît plus dans les listes mais peut être restauré.
	<?php if ($nbVentes > 0): ?>Ses <strong><?= (int)$nbVentes ?> vente(s)</strong> restent conservées et rattachées à lui.<?php endif; ?></p>

	<form method="POST" action="/clients/<?= (int)$client['id'] ?>/supprimer" class="formulaire">
		<?= champCsrf() ?>
		<div class="actions-formulaire">
			<button type="submit" class="bouton danger"><?= e(t('bouton.oui_supprimer')) ?></button>
			<a class="bouton secondaire" href="/clients/<?= (int)$client['id'] ?>"><?= e(t('bouton.annuler')) ?></a>
		</div>
	</form>
</div>
