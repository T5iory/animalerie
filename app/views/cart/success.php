<?php
/** @var int $orderId @var float $total */
?>
<section class="section">
	<div class="carte etat-succes">
		<p class="etat-succes-icone" aria-hidden="true"><?= icone('valide') ?></p>
		<h2>Commande confirmée !</h2>
		<p>Merci pour votre commande.</p>
		<div class="commande-info">
			<p><strong>Numéro de commande :</strong> #<?= (int)$orderId ?></p>
			<p><strong>Total :</strong> <?= ariary($total) ?></p>
		</div>
		<p>Vous recevrez bientôt une confirmation par email.</p>
		<div class="actions">
			<a class="bouton accent" href="/">Continuer mes achats</a>
			<?php if (estClientConnecte()): ?>
				<a class="bouton secondaire" href="/client/mon-compte">Voir mes commandes</a>
			<?php endif; ?>
		</div>
	</div>
</section>
