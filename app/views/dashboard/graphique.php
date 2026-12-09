<?php
/**
 * Graphique en barres « chiffre d'affaires par jour » en SVG, généré côté serveur.
 * Pourquoi des barres : on compare une quantité (CA) entre des jours → barres verticales,
 * axe qui part de 0 pour ne pas exagérer les écarts.
 * Accessibilité : chaque barre porte sa valeur en texte + tableau des données à côté.
 *
 * @var array $points  list<array{jour:string,total:float}>
 * @var string $titre
 */
$largeur = 720;
$hauteur = 280;
$margeG = 64; $margeD = 12; $margeH = 24; $margeB = 44;
$zoneL = $largeur - $margeG - $margeD;
$zoneH = $hauteur - $margeH - $margeB;

$max = max(array_column($points, 'total') ?: [0]);
// Graduation « ronde » : 1, 2 ou 5 × 10^n
$pas = 1;
if ($max > 0) {
	$brut = $max / 4;
	$puissance = 10 ** floor(log10($brut));
	foreach ([1, 2, 5, 10] as $m) {
		if ($m * $puissance >= $brut) { $pas = $m * $puissance; break; }
	}
}
$haut = $max > 0 ? $pas * ceil($max / $pas) : 4;
if ($max == 0) { $pas = 1; }

$n = count($points);
$largeurColonne = $zoneL / max(1, $n);
$largeurBarre = max(4, $largeurColonne * 0.62);
$espaceLibelle = $n > 14 ? (int)ceil($n / 10) : 1; // une date sur k si beaucoup de jours

$court = function (float $v): string {
	if ($v >= 1_000_000) { return rtrim(rtrim(number_format($v / 1_000_000, 1, ',', ''), '0'), ',') . ' M'; }
	if ($v >= 1000) { return rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',') . ' k'; }
	return number_format($v, 0, ',', ' ');
};
$y = fn(float $v) => $margeH + $zoneH - ($haut > 0 ? $v / $haut * $zoneH : 0);
$joursSemaine = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$total = array_sum(array_column($points, 'total'));
?>
<figure class="graphique">
	<svg viewBox="0 0 <?= $largeur ?> <?= $hauteur ?>" role="img" aria-labelledby="graph-titre graph-desc" preserveAspectRatio="xMidYMid meet">
		<title id="graph-titre"><?= e($titre) ?></title>
		<desc id="graph-desc">Graphique en barres. Total sur la période : <?= e(ariary($total)) ?>. Le détail jour par jour est dans le tableau sous le graphique.</desc>

		<!-- Grille horizontale + graduations -->
		<?php for ($v = 0; $v <= $haut + 0.0001; $v += ($max > 0 ? $pas : 1)): ?>
			<line class="graph-grille" x1="<?= $margeG ?>" x2="<?= $largeur - $margeD ?>" y1="<?= round($y($v), 1) ?>" y2="<?= round($y($v), 1) ?>"/>
			<text class="graph-axe" x="<?= $margeG - 8 ?>" y="<?= round($y($v) + 4, 1) ?>" text-anchor="end"><?= e($court($v)) ?></text>
		<?php endfor; ?>

		<?php foreach ($points as $i => $p): ?>
			<?php
			$cx = $margeG + $largeurColonne * ($i + 0.5);
			$yb = $y((float)$p['total']);
			$ts = strtotime($p['jour']);
			$estAujourdhui = $p['jour'] === date('Y-m-d');
			?>
			<g>
				<rect class="graph-barre<?= $estAujourdhui ? ' graph-barre-jour' : '' ?>" x="<?= round($cx - $largeurBarre / 2, 1) ?>" y="<?= round($yb, 1) ?>"
					width="<?= round($largeurBarre, 1) ?>" height="<?= round($margeH + $zoneH - $yb, 1) ?>" rx="3">
					<title><?= e(date('d/m/Y', $ts) . ' : ' . ariary($p['total'])) ?></title>
				</rect>
				<?php if ($n <= 14 && $p['total'] > 0): ?>
					<text class="graph-valeur" x="<?= round($cx, 1) ?>" y="<?= round($yb - 6, 1) ?>" text-anchor="middle"><?= e($court((float)$p['total'])) ?></text>
				<?php endif; ?>
				<?php if ($i % $espaceLibelle === 0 || $estAujourdhui): ?>
					<text class="graph-axe<?= $estAujourdhui ? ' graph-axe-jour' : '' ?>" x="<?= round($cx, 1) ?>" y="<?= $hauteur - $margeB + 18 ?>" text-anchor="middle"><?= $estAujourdhui ? 'auj.' : e($joursSemaine[(int)date('w', $ts)]) ?></text>
					<text class="graph-axe" x="<?= round($cx, 1) ?>" y="<?= $hauteur - $margeB + 34 ?>" text-anchor="middle"><?= e(date('d/m', $ts)) ?></text>
				<?php endif; ?>
			</g>
		<?php endforeach; ?>
		<line class="graph-base" x1="<?= $margeG ?>" x2="<?= $largeur - $margeD ?>" y1="<?= $margeH + $zoneH ?>" y2="<?= $margeH + $zoneH ?>"/>
	</svg>
	<figcaption class="muted petit">Montants en ariary (k = milliers). Barre la plus foncée = aujourd'hui (journée en cours).</figcaption>
	<details class="donnees-graphique">
		<summary>Voir les données sous forme de tableau</summary>
		<div class="tableau-conteneur"><table class="tableau">
			<thead><tr><th>Jour</th><th class="nombre">Chiffre d'affaires</th></tr></thead>
			<tbody>
				<?php foreach ($points as $p): ?>
					<tr><td><?= e(dateFr($p['jour'])) ?></td><td class="nombre"><?= ariary($p['total']) ?></td></tr>
				<?php endforeach; ?>
				<tr><th>Total</th><th class="nombre"><?= ariary($total) ?></th></tr>
			</tbody>
		</table></div>
	</details>
</figure>
