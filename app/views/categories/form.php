<?php
/** @var ?array $categorie @var array $erreurs @var string $nom */
$estCreation = $categorie === null;
?>
<?= filAriane(['Catégories' => '/categories', $estCreation ? 'Nouvelle catégorie' : 'Renommer' => null]) ?>
<div class="carte carte-formulaire">
	<h1><?= $estCreation ? 'Nouvelle catégorie' : 'Renommer « ' . e($categorie['nom']) . ' »' ?></h1>
	<form method="POST" action="<?= $estCreation ? '/categories' : '/categories/' . (int)$categorie['id'] ?>" class="formulaire" novalidate>
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>
		<div class="champ">
			<label for="nom">Nom *</label>
			<input type="text" id="nom" name="nom" value="<?= e($nom) ?>" required maxlength="60" <?= !empty($erreurs['nom']) ? 'aria-invalid="true" aria-describedby="err-nom"' : '' ?>>
			<?php if (!empty($erreurs['nom'])): ?><p class="erreur-champ" id="err-nom">⚠ <?= e($erreurs['nom']) ?></p><?php endif; ?>
		</div>
		<div class="actions-formulaire">
			<button type="submit" class="bouton" data-chargement="Enregistrement…"><?= $estCreation ? 'Créer' : 'Enregistrer' ?></button>
			<a class="bouton secondaire" href="/categories">Annuler</a>
		</div>
	</form>
</div>
