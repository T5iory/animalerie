<?php
/** @var array $article @var array $erreurs @var bool $estCreation @var string $action @var array $categories @var string $urlListe */
$val = fn(string $champ) => e($article[$champ] ?? '');
$aria = fn(string $champ) => !empty($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
$erreur = fn(string $champ) => !empty($erreurs[$champ])
	? '<p class="erreur-champ" id="err-' . $champ . '">⚠ ' . e($erreurs[$champ]) . '</p>'
	: '';
$annuler = $estCreation ? $urlListe : '/articles/' . (int)$article['id'];
?>
<?= filAriane($estCreation ? ['Articles' => $urlListe, 'Nouvel article' => null] : ['Articles' => $urlListe, (string)$article['nom'] => '/articles/' . (int)$article['id'], 'Modifier' => null]) ?>
<div class="carte carte-formulaire">
	<h1><?= $estCreation ? 'Nouvel article' : 'Modifier l\'article' ?></h1>
	<?php if ($erreurs !== []): ?>
		<div class="message message-erreur" role="alert">⚠ L'article n'a pas été enregistré : corrigez le(s) <?= count($erreurs) ?> champ(s) signalé(s). Votre saisie a été conservée.</div>
	<?php endif; ?>

	<form method="POST" action="<?= e($action) ?>" class="formulaire" novalidate>
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>
		<p class="muted petit">Les champs marqués * sont obligatoires.</p>

		<div class="champ">
			<label for="nom">Nom de l'article *</label>
			<input type="text" id="nom" name="nom" value="<?= $val('nom') ?>" required maxlength="150" <?= $aria('nom') ?>>
			<?= $erreur('nom') ?>
		</div>

		<div class="champ">
			<label for="category_id">Catégorie *</label>
			<select id="category_id" name="category_id" required <?= $aria('category_id') ?>>
				<option value="">— Choisir —</option>
				<?php foreach ($categories as $c): ?>
					<option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === (string)($article['category_id'] ?? '') ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
				<?php endforeach; ?>
			</select>
			<?= $erreur('category_id') ?>
		</div>

		<div class="grille-champs">
			<div class="champ">
				<label for="prix">Prix (Ar) *</label>
				<input type="text" inputmode="numeric" id="prix" name="prix" value="<?= e(is_numeric($article['prix'] ?? '') ? (string)(int)$article['prix'] : (string)($article['prix'] ?? '')) ?>" required placeholder="25000" <?= $aria('prix') ?>>
				<?= $erreur('prix') ?>
			</div>
			<div class="champ">
				<label for="stock">Stock *</label>
				<input type="number" id="stock" name="stock" min="0" step="1" value="<?= $val('stock') ?>" required <?= $aria('stock') ?>>
				<?= $erreur('stock') ?>
			</div>
		</div>

		<div class="champ">
			<label for="description">Description</label>
			<textarea id="description" name="description" rows="3" maxlength="1000" <?= $aria('description') ?>><?= $val('description') ?></textarea>
			<?= $erreur('description') ?>
		</div>

		<label class="case">
			<input type="checkbox" name="disponible" value="1" <?= !empty($article['disponible']) ? 'checked' : '' ?>>
			En vente (décocher pour retirer l'article sans le supprimer)
		</label>

		<div class="actions-formulaire">
			<button type="submit" class="bouton" data-chargement="Enregistrement…"><?= $estCreation ? 'Ajouter l\'article' : 'Enregistrer' ?></button>
			<a class="bouton secondaire" href="<?= e($annuler) ?>">Annuler</a>
		</div>
	</form>
</div>
