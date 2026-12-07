<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benefice par jour</title>
</head>
<body>
    <?php if (isset($listebenefic) && !empty($listebenefic)): ?>
        <table border="1">
            <tr>
                <th>Jour</th>
                <th>Bénéfice Total</th>
            </tr>
            <?php foreach ($listebenefic as $benefic): ?>
                <tr>
                    <td><?= htmlspecialchars($benefic['datytrajet']) ?></td>
                    <td><?= htmlspecialchars($benefic['Benefice']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>Aucune donnée de bénéfice trouvée.</p>
    <?php endif; ?>
</body>
</html>