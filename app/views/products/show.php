<?php
/** @var array $article @var array $ventes @var array $user @var string $urlListe */
use app\models\ProductModel;

$statuts = STATUTS_VENTE;
$bas = (int)$article['stock'] <= ProductModel::seuil($article);
?>
<?= filAriane(['Articles' => $urlListe, $article['nom'] => null]) ?>

<div class="barre-actions">
	<h1><?= e($article['nom']) ?></h1>
	<div class="groupe-boutons">
		<?php if (peut('articles.gerer', $user)): ?>
			<a class="bouton secondaire" href="/articles/<?= (int)$article['id'] ?>/modifier"><?= e(t('bouton.modifier')) ?></a>
			<a class="bouton danger" href="/articles/<?= (int)$article['id'] ?>/supprimer"><?= e(t('bouton.supprimer')) ?></a>
		<?php endif; ?>
		<a class="lien" href="<?= e($urlListe) ?>">← <?= e(t('bouton.retour_liste')) ?></a>
	</div>
</div>

<div class="grille-2">
	<div class="carte">
		<img class="photo-article" src="<?= e(imageArticle($article)) ?>" alt="<?= e($article['nom']) ?>" width="600" height="450">
		<h2>Informations</h2>
		<dl class="details">
			<dt>Catégorie</dt><dd><a href="/articles?categorie=<?= (int)$article['category_id'] ?>"><?= e($article['categorie']) ?></a></dd>
			<dt>Prix</dt><dd><?= ariary($article['prix']) ?></dd>
			<dt>Stock</dt>
			<dd>
				<?= (int)$article['stock'] ?>
				<?php if ($bas): ?><span class="etiquette etiquette-alerte"><?= icone('alerte') ?> Stock bas</span><?php endif; ?>
				<span class="muted petit">· alerte à <?= ProductModel::seuil($article) ?> ou moins</span>
			</dd>
			<dt>En vente</dt><dd><?= (int)$article['disponible'] ? 'Oui' : 'Non (retiré de la vente)' ?></dd>
			<dt>Description</dt><dd><?= $article['description'] !== null && $article['description'] !== '' ? e($article['description']) : '<span class="muted">—</span>' ?></dd>
			<dt>Ajouté le</dt><dd><?= e(dateFr($article['created_at'])) ?></dd>
		</dl>
	</div>

	<div class="carte">
		<h2>Ventes de l'article (<?= (int)$ventes['total'] ?>)</h2>
		<?php if (empty($ventes['ventes'])): ?>
			<p class="muted">Cet article n'a pas encore été vendu.</p>
		<?php else: ?>
			<div class="tableau-conteneur"><table class="tableau">
				<thead><tr><th>Date</th><th>Client</th><th class="nombre">Qté</th><th class="nombre">Prix unitaire</th><th>Statut</th></tr></thead>
				<tbody>
					<?php foreach ($ventes['ventes'] as $v): ?>
						<tr>
							<td><?= e(dateFr($v['created_at'])) ?></td>
							<td><?= e($v['client']) ?></td>
							<td class="nombre"><?= (int)$v['quantite'] ?></td>
							<td class="nombre"><?= ariary($v['prix_unitaire']) ?></td>
							<td><?= e($statuts[$v['statut']] ?? $v['statut']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table></div>
			<?= pagination($ventes, 'page', 'vente(s)') ?>
			<p class="muted petit">Le prix unitaire est celui figé au moment de la vente.</p>
		<?php endif; ?>
	</div>
</div>
