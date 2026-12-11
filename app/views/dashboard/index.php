<?php
/** @var ?array $donnees @var int $jours @var ?string $calculeLe @var ?bool $erreur */
use app\controllers\DashboardController;

$periode = t('tableau.' . $jours);
?>
<div class="barre-actions">
	<h1><?= e(t('menu.tableau')) ?></h1>
	<form method="GET" action="/tableau-de-bord" class="filtres sans-marge">
		<label for="jours"><?= e(t('tableau.periode')) ?></label>
		<select id="jours" name="jours">
			<?php foreach (array_keys(DashboardController::PERIODES) as $j): ?>
				<option value="<?= $j ?>" <?= $j === $jours ? 'selected' : '' ?>><?= e(t('tableau.' . $j)) ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="bouton secondaire"><?= e(t('bouton.afficher')) ?></button>
	</form>
</div>

<div class="bienvenue">
	<img src="/images/chaton.jpg" alt="" width="64" height="64">
	<p><strong><?= e(t('tableau.activite')) ?></strong><br><span class="muted"><?= e(t('tableau.aide')) ?></span></p>
</div>

<?php if ($donnees === null): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true"><?= icone('graphique') ?></p>
		<?php if (!empty($erreur)): ?>
			<p><strong><?= e(t('tableau.erreur')) ?></strong></p>
			<p class="muted"><?= e(t('tableau.erreur_aide')) ?></p>
			<a class="bouton secondaire" href="/tableau-de-bord?jours=<?= (int)$jours ?>"><?= e(t('bouton.reessayer')) ?></a>
		<?php else: ?>
			<p><strong><?= e(t('tableau.vide')) ?></strong></p>
		<?php endif; ?>
	</div>
<?php else: ?>
	<p class="muted petit"><?= e(t('tableau.calcule', ['date' => $calculeLe])) ?></p>

	<div class="grille-indicateurs">
		<div class="carte indicateur">
			<p class="indicateur-libelle"><?= e(t('tableau.ca_jour')) ?></p>
			<p class="indicateur-valeur"><?= ariary($donnees['ca_jour']) ?></p>
			<p class="indicateur-date muted"><?= e(t('tableau.aujourdhui', ['date' => date('d/m/Y')])) ?> · <a href="/ventes?statut=payee&amp;du=<?= e(date('Y-m-d')) ?>&amp;au=<?= e(date('Y-m-d')) ?>"><?= e(t('tableau.verifier')) ?></a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle"><?= e(t('tableau.ventes_jour')) ?></p>
			<p class="indicateur-valeur"><?= (int)$donnees['nb_ventes_jour'] ?></p>
			<p class="indicateur-date muted"><?= e(t('tableau.hors_annulees')) ?> · <a href="/ventes?du=<?= e(date('Y-m-d')) ?>&amp;au=<?= e(date('Y-m-d')) ?>"><?= e(t('tableau.voir')) ?></a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle"><?= e(t('tableau.ca_periode')) ?></p>
			<p class="indicateur-valeur"><?= ariary($donnees['ca_periode']) ?></p>
			<p class="indicateur-date muted"><?= e(t('tableau.depuis', ['date' => dateFr($donnees['debut'])])) ?> · <a href="/ventes?statut=payee&amp;du=<?= e($donnees['debut']) ?>&amp;au=<?= e(date('Y-m-d')) ?>"><?= e(t('tableau.verifier')) ?></a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle"><?= e(t('tableau.attente')) ?></p>
			<p class="indicateur-valeur"><?= (int)$donnees['en_attente'] ?></p>
			<p class="indicateur-date muted"><?= e(t('tableau.a_encaisser', ['montant' => ariary($donnees['montant_attente'])])) ?> · <?= e($periode) ?> · <a href="/ventes?statut=en_cours&amp;du=<?= e($donnees['debut']) ?>&amp;au=<?= e(date('Y-m-d')) ?>"><?= e(t('tableau.voir')) ?></a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle"><?= e(t('tableau.top')) ?></p>
			<?php if (!empty($donnees['top_article'])): ?>
				<p class="indicateur-valeur indicateur-texte"><?= e($donnees['top_article']['nom']) ?></p>
				<p class="indicateur-date muted"><?= e(t('tableau.vendus', ['n' => (int)$donnees['top_article']['quantite']])) ?> · <?= e($periode) ?></p>
			<?php else: ?>
				<p class="indicateur-valeur indicateur-texte">—</p>
				<p class="indicateur-date muted"><?= e(t('tableau.aucune_vente')) ?> · <?= e($periode) ?></p>
			<?php endif; ?>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle">Commandes en attente</p>
			<p class="indicateur-valeur"><?= (int)$donnees['nb_attente'] ?></p>
			<p class="indicateur-date muted">Statut « en cours » · <a href="/ventes?statut=en_cours">voir</a></p>
		</div>
	</div>

	<div class="grille-tableau-bord">
		<section class="carte">
			<h2><?= e(t('tableau.ca_par_jour')) ?> <span class="muted petit">· <?= e($periode) ?></span></h2>
			<?php if (array_sum(array_column($donnees['ca_par_jour'], 'total')) == 0): ?>
				<p class="muted"><?= e(t('tableau.graphique_vide')) ?></p>
			<?php else: ?>
				<?= rendreVue('dashboard/graphique', ['points' => $donnees['ca_par_jour'], 'titre' => t('tableau.ca_par_jour') . ', ' . $periode]) ?>
			<?php endif; ?>
		</section>

		<section class="carte">
			<h2><?= e(t('alerte.titre')) ?></h2>
			<?php
			$nbStock = (int)$donnees['nb_stock_bas'];
			// null tant que DashboardModel ne compte pas les ventes en retard (tâche A5)
			$nbRetards = isset($donnees['nb_retards']) ? (int)$donnees['nb_retards'] : null;
			?>
			<?php if ($nbStock + (int)$nbRetards === 0): ?>
				<p><?= icone('valide') ?> <?= e(t($nbRetards === null ? 'alerte.aucune_stock' : 'alerte.aucune')) ?></p>
			<?php endif; ?>

			<?php if ((int)$nbRetards > 0): ?>
				<div class="message message-alerte">
					<p><?= icone('horloge') ?> <strong><?= e(t('alerte.retard', ['n' => $nbRetards])) ?></strong><br><span class="petit"><?= e(t('alerte.retard_aide')) ?></span></p>
					<a class="lien" href="/ventes?retard=1"><?= e(t('alerte.voir_liste')) ?> →</a>
				</div>
			<?php endif; ?>

			<?php if ($nbStock > 0): ?>
				<div class="message message-alerte">
					<p><?= icone('colis') ?> <strong><?= e(t('alerte.stock', ['n' => $nbStock])) ?></strong></p>
					<a class="lien" href="/articles?stock=bas"><?= e(t('alerte.voir_liste')) ?> →</a>
				</div>
				<ul class="liste-alertes">
					<?php foreach ($donnees['stock_bas'] as $a): ?>
						<li>
							<a href="/articles/<?= (int)$a['id'] ?>"><?= e($a['nom']) ?></a>
							<span class="etiquette <?= (int)$a['stock'] === 0 ? 'etiquette-danger' : 'etiquette-alerte' ?>"><?= (int)$a['stock'] === 0 ? e(t('alerte.epuise')) : e(t('alerte.reste', ['n' => (int)$a['stock']])) ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>
