<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insertion -Trans ITU</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <header>
        <div class="container">
            <nav>
                <a href="/" class="logo">Trans ITU</a>
                <ul class="menu">
                    <li><a href="/">Accueil</a></li>
                    <li><a href="/ListevoitureParJ">Liste/j vehicule&chauffeur</a></li>
                    <li><a href="/BeneficeVoiture">total benefice/vehicule</a></li>
                    <li><a href="/BeneficeJour">total benefice/j</a></li>
                    <li><a href="/trajetrentable">trajet le plus rentable/j</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <br>
        <h1>Insertion de donnees par trajet</h1>
        <h3>INSERTION :</h3>
        <section class="product-list">
            <form action="/insertionbase" method="post">
                <?php if (!empty($vehicules) && !empty($chauffeurs)) { ?>
                    <p><label>Choisir un chauffeur :</label>
                        <select name="chauffeur">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($chauffeurs as $c) { ?>
                                <option value="<?= $c['idchauffeur'] ?>"><?= $c['nomchauffeur'] ?></option>
                            <?php } ?>
                        </select>
                    </p>

                    <p><label>Choisir un véhicule :</label>
                        <select name="vehicule">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($vehicules as $v) { ?>
                                <option value="<?= $v['idvehicule'] ?>"><?= $v['nomvehicule'] ?></option>
                            <?php } ?>
                        </select>
                    </p>
                <?php } ?>
                <p>distance du trajet : <input type="number" name="distanceT" id="distanceT"></p>
                <p>date du trajet : <input type="date" name="dateT" id="dateT"></p>
                <p>heure debut du trajet : <input type="time" name="debutT" id="debutT"></p>
                <p>heure fin du trajet : <input type="time" name="finT" id="finT"></p>
                <p>montant recette : <input type="number" name="Mrecette" id="Mrecette"></p>
                <p>montant carburant : <input type="number" name="Mcarburant" id="Mcarburant"></p>
                <p><input type="submit" value="valider"></p>
            </form>
        </section>
    </main>
    <footer>
        <p>&copy; 2025 Trans ITU</p>
    </footer>
</body>

</html>