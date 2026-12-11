<?php
/** @var array $saisie @var array $erreurs @var int $nbLignes @var array $clients @var array $produits @var string $urlListe @var array $user */
$aria = fn(string $champ) => !empty($erreurs[$champ]) ? 'aria-invalid="true" aria-describedby="err-' . $champ . '"' : '';
$erreur = fn(string $champ) => !empty($erreurs[$champ])
	? '<p class="erreur-champ" id="err-' . $champ . '">' . e($erreurs[$champ]) . '</p>'
	: '';
?>
<?= filAriane(['Ventes' => $urlListe, 'Nouvelle vente' => null]) ?>
<div class="carte carte-formulaire">
	<h1><?= e(t('titre.nouvelle_vente')) ?></h1>
	<?php if ($erreurs !== []): ?>
		<div class="message message-erreur" role="alert"><?= icone('alerte') ?> La vente n'a pas été enregistrée : corrigez les points signalés. Votre saisie a été conservée.</div>
	<?php endif; ?>

	<?php if ($produits === []): ?>
		<div class="message message-alerte">Aucun article n'est disponible à la vente (tous épuisés ou retirés).</div>
	<?php endif; ?>

	<form method="POST" action="/ventes" class="formulaire" novalidate data-envoi-reseau>
		<?= champCsrf() ?>
		<?= champEnvoiUnique() ?>

		<div class="champ">
			<label for="customer_id">Client *</label>
			<select id="customer_id" name="customer_id" required <?= $aria('customer_id') ?>>
				<option value="">— Choisir un client —</option>
				<?php foreach ($clients as $c): ?>
					<option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)$saisie['customer_id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?> (<?= e($c['telephone']) ?>)</option>
				<?php endforeach; ?>
			</select>
			<?= $erreur('customer_id') ?>
			<p class="muted petit">Client absent de la liste ? <a href="/clients/nouveau">Créer le client</a> d'abord.</p>
		</div>

		<fieldset class="champ">
			<legend>Articles * <span class="muted petit">(laissez une ligne vide pour l'ignorer)</span></legend>
			<?php for ($i = 0; $i < $nbLignes; $i++): $ligne = $saisie['lignes'][$i] ?? ['produit' => 0, 'quantite' => '1']; ?>
				<div class="grille-champs">
					<div>
						<label for="produit-<?= $i ?>" class="sr-only">Article <?= $i + 1 ?></label>
						<select id="produit-<?= $i ?>" name="produit[<?= $i ?>]" <?= $aria('lignes') ?>>
							<option value="">— Article —</option>
							<?php foreach ($produits as $p): ?>
								<option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)$ligne['produit'] ? 'selected' : '' ?>>
									<?= e($p['categorie'] . ' · ' . $p['nom']) ?> — <?= ariary($p['prix']) ?> (stock <?= (int)$p['stock'] ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label for="quantite-<?= $i ?>" class="sr-only">Quantité ligne <?= $i + 1 ?></label>
						<input type="number" id="quantite-<?= $i ?>" name="quantite[<?= $i ?>]" min="1" step="1" value="<?= e($ligne['quantite']) ?>">
					</div>
				</div>
			<?php endfor; ?>
			<?= $erreur('lignes') ?>
		</fieldset>

		<div class="champ">
			<label for="statut">Statut</label>
			<select id="statut" name="statut">
				<option value="payee" <?= $saisie['statut'] === 'payee' ? 'selected' : '' ?>>Payée</option>
				<option value="en_cours" <?= $saisie['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours (paiement à venir)</option>
			</select>
		</div>

		<p class="muted petit">Le total est calculé au moment de l'enregistrement avec les prix actuels ; le stock baisse en même temps.</p>
		<div class="actions-formulaire">
			<button type="submit" class="bouton" data-chargement="<?= e(t('bouton.enregistrement')) ?>"><?= e(t('bouton.enregistrer_vente')) ?></button>
			<a class="bouton secondaire" href="<?= e($urlListe) ?>"><?= e(t('bouton.annuler')) ?></a>
		</div>
	</form>
</div>
