<?php
/*
 * Crédits des photos (Wikimedia Commons, licences libres). Affichés sur /credits-photos.
 * Les licences CC BY et CC BY-SA imposent de citer l'auteur, la licence et la source.
 */
$cc0   = ['CC0', 'https://creativecommons.org/publicdomain/zero/1.0/'];
$bysa4 = ['CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0'];
$p = fn(string $f, string $sujet, string $auteur, array $lic, string $source) =>
	['fichier' => $f, 'sujet' => $sujet, 'auteur' => $auteur, 'licence' => $lic[0], 'licence_url' => $lic[1], 'source' => $source];

$photos = [
	$p('/images/chiot.jpg', 'Chiot (accueil)', 'Meine Mutter', $bysa4, 'https://commons.wikimedia.org/wiki/File:2017-07-06_Hunde_Berlin-Karow_06.jpg'),
	$p('/images/chaton.jpg', 'Chaton', 'ksphotofive', $cc0, 'https://commons.wikimedia.org/wiki/File:A_seemingly_innocent_kitten_(Pixabay).jpg'),
	$p('/images/nourriture.jpg', 'Catégorie Nourriture', 'Jeff the Obscure', $cc0, 'https://commons.wikimedia.org/wiki/File:Feral_mother_cat_and_kittens.JPG'),
	$p('/images/accessoires.jpg', 'Catégorie Accessoires', 'Kürschner', ['Domaine public', ''], 'https://commons.wikimedia.org/wiki/File:K%C3%B6-Hund_mit_Nerz,_Januar_2012.jpg'),
	$p('/images/soins.jpg', 'Catégorie Soins', 'Kjeldgaardcameron', $bysa4, 'https://commons.wikimedia.org/wiki/File:Cute_bath_dog.jpg'),
	$p('/images/animaux.jpg', 'Catégorie Animaux', 'Padaguan', $bysa4, 'https://commons.wikimedia.org/wiki/File:Mini_rex_bunny.jpg'),
];

// Photos des articles (public/images/produits/), générées lors de la sélection
$produits = __DIR__ . '/credits_produits.php';
return is_file($produits) ? array_merge($photos, require $produits) : $photos;
