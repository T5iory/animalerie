<?php if (!empty($_SESSION['flash'])):
    $flashType = $_SESSION['flash']['type'];
    $flashMessage = $_SESSION['flash']['message'];
    unset($_SESSION['flash']);
?>
    <?php if ($flashType === 'success'): ?>
        <p role="status"><strong>Succès :</strong> <?= htmlspecialchars($flashMessage) ?></p>
    <?php else: ?>
        <p role="alert"><strong>Erreur :</strong> <?= htmlspecialchars($flashMessage) ?></p>
    <?php endif; ?>
<?php endif; ?>
