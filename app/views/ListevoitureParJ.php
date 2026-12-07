<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ListeVoiture</title>
</head>
<body>
    <form action="/ListevoitureParJ" method="get">
        <label for="daty">Date:</label>
        <input type="date" id="daty" name="daty" required>
        <button type="submit">Get Liste Voiture</button>
    </form>

    <?php if (isset($listevoiture) && !empty($listevoiture)): ?>
        <h2>Liste des Voitures pour la date : <?= htmlspecialchars($daty) ?></h2>
        <table border="1">
            
            <tr>
                <th>ID Véhicule</th>
                <th>Nom Chauffeur</th>
                <th>Kilomètres Parcourus</th>
                <th>Montant Carburant</th>
                <th>Recette</th>
            </tr>

            <?php foreach ($listevoiture as $voiture): ?>
                <tr>
                    <td><?= htmlspecialchars($voiture['idvehicule']) ?></td>
                    <td><?= htmlspecialchars($voiture['nomchauffeur']) ?></td>
                    <td><?= htmlspecialchars($voiture['Km']) ?></td>
                    <td><?= htmlspecialchars($voiture['MontantCarburant']) ?></td>
                    <td><?= htmlspecialchars($voiture['Recette']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

    <?php elseif (isset($listevoiture)): ?>
        <p>Aucune donnée trouvée pour la date sélectionnée.</p>
    <?php endif; ?>

</body>
</html>