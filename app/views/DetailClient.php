<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails du client</title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Accueil</a>
            <a href="/clients">Retour aux clients</a>
        </nav>
    </header>

    <main>
        <h1>Détails du client</h1>

        <p><strong>Nom :</strong> <?= htmlspecialchars($client['nom']) ?></p>
        <p><strong>Prénom :</strong> <?= htmlspecialchars($client['prenom']) ?></p>
        <p><strong>Téléphone :</strong> <?= htmlspecialchars($client['telephone']) ?></p>
        <p><strong>E-mail :</strong> <?= htmlspecialchars($client['email'] ?? '') ?></p>
        <p><strong>Adresse :</strong> <?= htmlspecialchars($client['adresse'] ?? '') ?></p>

        <h2>Ventes du client</h2>

        <?php if (!empty($ventes)): ?>
            <table border="1">
                <tr>
                    <th>N° vente</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix unitaire</th>
                    <th>Total vente</th>
                </tr>

                <?php foreach ($ventes as $vente): ?>
                    <tr>
                        <td><?= htmlspecialchars($vente['id']) ?></td>
                        <td><?= htmlspecialchars($vente['created_at']) ?></td>
                        <td><?= htmlspecialchars($vente['statut']) ?></td>
                        <td><?= htmlspecialchars($vente['produit']) ?></td>
                        <td><?= htmlspecialchars($vente['quantite']) ?></td>
                        <td><?= htmlspecialchars($vente['prix_unitaire']) ?></td>
                        <td><?= htmlspecialchars($vente['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>Ce client n’a encore enregistré aucune vente.</p>
            <p><a href="/clients">Retour à la liste des clients</a></p>
        <?php endif; ?>
    </main>
</body>
</html>
