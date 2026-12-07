<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voiture dipo - Trans ITU</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <header>
        <div class="container">
            <nav>
                <a href="/" class="logo">Trans ITU</a>
                <ul class="menu">
                    <li><a href="/">Accueil</a></li>
                    <li><a href="/insert">inserer donnees</a></li>
                    <li><a href="/ListevoitureParJ">Liste/j vehicule&chauffeur</a></li>
                    <li><a href="/BeneficeVoiture">total benefice/vehicule</a></li>
                    <li><a href="/BeneficeJour">total benefice/j</a></li>
                    <li><a href="/trajetrentable">trajet le plus rentable/j</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Voiture Disponible</h1>
        <form action="/VoitureDispo" method="get">
            <p>entrer une date : <input type="date" name="daty" id="daty"></p>
            <input type="submit" value="valider">
        </form>
        <?php if (!empty($VD)) { ?>
            <h2>Voitures dispo pour la date : <?= htmlspecialchars($daty) ?></h2>
            <table border="1">
                <tr>
                    <th>id du vehicule</th>
                    <th>Nom du vehicule</th>
                </tr>
                <?php foreach ($VD as $value) { ?>
                    <tr>
                        <td><?= $value['idvehicule'] ?></td>
                        <td><?= $value['nomvehicule'] ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    </main>
    <footer>
        <p>&copy; 2025 Trans ITU</p>
    </footer>
</body>

</html>