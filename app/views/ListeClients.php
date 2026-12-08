<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des clients</title>
</head>
<body>
    <header>
        <nav>
            <a href="/">Accueil</a>
            <a href="/produit">Produits</a>
            <a href="/clients">Clients</a>
        </nav>
    </header>

    <main>
        <h1>Liste des clients</h1>

        <?php if (!empty($clients)): ?>
            <table border="1">
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Téléphone</th>
                    <th>E-mail</th>
                    <th>Détails</th>
                </tr>

                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= htmlspecialchars($client['id']) ?></td>
                        <td><?= htmlspecialchars($client['nom']) ?></td>
                        <td><?= htmlspecialchars($client['prenom']) ?></td>
                        <td><?= htmlspecialchars($client['telephone']) ?></td>
                        <td><?= htmlspecialchars($client['email'] ?? '') ?></td>
                        <td>
                            <a href="/client/<?= htmlspecialchars($client['id']) ?>">Voir les ventes</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>Aucun client n’est enregistré pour le moment.</p>
            <p><a href="/">Retour à l’accueil</a></p>
        <?php endif; ?>

        <?php require __DIR__ . '/_pagination.php'; ?>
    </main>
</body>
</html>
