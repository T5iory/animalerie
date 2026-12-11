<?php
/** @var ?array $donnees @var int $jours @var ?string $calculeLe @var ?bool $erreur */
use app\controllers\DashboardController;
use app\models\ProductModel;

$periode = DashboardController::PERIODES[$jours];
?>
<div class="barre-actions">
	<h1>Tableau de bord</h1>
	<form method="GET" action="/tableau-de-bord" class="filtres sans-marge">
		<label for="jours">Période :</label>
		<select id="jours" name="jours">
			<?php foreach (DashboardController::PERIODES as $j => $libelle): ?>
				<option value="<?= $j ?>" <?= $j === $jours ? 'selected' : '' ?>><?= e($libelle) ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="bouton secondaire">Afficher</button>
	</form>
</div>

<div class="bienvenue">
	<img src="/images/chaton.jpg" alt="" width="64" height="64">
	<p><strong>Activité du magasin</strong><br><span class="muted">Chaque chiffre renvoie à la liste détaillée qui permet de le vérifier.</span></p>
</div>

<?php if ($donnees === null): ?>
	<div class="carte etat-vide">
		<p class="etat-vide-icone" aria-hidden="true">📊</p>
		<?php if (!empty($erreur)): ?>
			<p><strong>Les indicateurs n'ont pas pu être calculés.</strong></p>
			<p class="muted">Réessayez dans un instant. Si le problème continue, prévenez l'administrateur.</p>
			<a class="bouton secondaire" href="/tableau-de-bord?jours=<?= (int)$jours ?>">Réessayer</a>
		<?php else: ?>
			<p><strong>Aucune donnée à afficher.</strong></p>
		<?php endif; ?>
	</div>
<?php else: ?>
	<p class="muted petit">Chiffres calculés le <?= e($calculeLe) ?> à partir des ventes enregistrées. CA = ventes « payées » ; les ventes annulées ne sont jamais comptées.</p>

	<div class="grille-indicateurs">
		<div class="carte indicateur">
			<p class="indicateur-libelle">Chiffre d'affaires du jour</p>
			<p class="indicateur-valeur"><?= ariary($donnees['ca_jour']) ?></p>
			<p class="indicateur-date muted">Aujourd'hui, <?= e(date('d/m/Y')) ?> · <a href="/ventes?statut=payee&amp;du=<?= e(date('Y-m-d')) ?>&amp;au=<?= e(date('Y-m-d')) ?>">vérifier</a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle">Ventes du jour</p>
			<p class="indicateur-valeur"><?= (int)$donnees['nb_ventes_jour'] ?></p>
			<p class="indicateur-date muted">Aujourd'hui, hors ventes annulées · <a href="/ventes?du=<?= e(date('Y-m-d')) ?>&amp;au=<?= e(date('Y-m-d')) ?>">voir</a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle">Chiffre d'affaires de la période</p>
			<p class="indicateur-valeur"><?= ariary($donnees['ca_periode']) ?></p>
			<p class="indicateur-date muted">Du <?= e(dateFr($donnees['debut'])) ?> à aujourd'hui · <a href="/ventes?statut=payee&amp;du=<?= e($donnees['debut']) ?>&amp;au=<?= e(date('Y-m-d')) ?>">vérifier</a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle">Ventes en attente</p>
			<p class="indicateur-valeur"><?= (int)$donnees['en_attente'] ?></p>
			<p class="indicateur-date muted">« En cours », <?= ariary($donnees['montant_attente']) ?> à encaisser · <?= e($periode) ?> · <a href="/ventes?statut=en_cours&amp;du=<?= e($donnees['debut']) ?>&amp;au=<?= e(date('Y-m-d')) ?>">voir</a></p>
		</div>
		<div class="carte indicateur">
			<p class="indicateur-libelle">Article le plus vendu</p>
			<?php if (!empty($donnees['top_article'])): ?>
				<p class="indicateur-valeur indicateur-texte"><?= e($donnees['top_article']['nom']) ?></p>
				<p class="indicateur-date muted"><?= (int)$donnees['top_article']['quantite'] ?> vendu(s) · <?= e($periode) ?></p>
			<?php else: ?>
				<p class="indicateur-valeur indicateur-texte">—</p>
				<p class="indicateur-date muted">Aucune vente · <?= e($periode) ?></p>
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
			<h2>Chiffre d'affaires par jour <span class="muted petit">· <?= e($periode) ?></span></h2>
			<?php if (array_sum(array_column($donnees['ca_par_jour'], 'total')) == 0): ?>
				<p class="muted">Aucune vente payée sur la période : rien à afficher.</p>
			<?php else: ?>
				<?= rendreVue('dashboard/graphique', ['points' => $donnees['ca_par_jour'], 'titre' => 'Chiffre d\'affaires par jour, ' . $periode]) ?>
			<?php endif; ?>
		</section>

		<section class="carte">
			<h2>⚠ Stock bas <span class="muted petit">(≤ <?= ProductModel::SEUIL_STOCK_BAS ?>)</span></h2>
			<?php if (empty($donnees['stock_bas'])): ?>
				<p>✔ Aucun article en stock bas.</p>
			<?php else: ?>
				<ul class="liste-alertes">
					<?php foreach ($donnees['stock_bas'] as $a): ?>
						<li>
							<a href="/articles/<?= (int)$a['id'] ?>"><?= e($a['nom']) ?></a>
							<span class="etiquette <?= (int)$a['stock'] === 0 ? 'etiquette-danger' : 'etiquette-alerte' ?>"><?= (int)$a['stock'] === 0 ? '✖ épuisé' : 'reste ' . (int)$a['stock'] ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<a class="lien" href="/articles?stock_bas=1"><?= (int)$donnees['nb_stock_bas'] > count($donnees['stock_bas'])
					? 'Voir les ' . (int)$donnees['nb_stock_bas'] . ' articles en stock bas →'
					: 'Voir la liste filtrée →' ?></a>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>
