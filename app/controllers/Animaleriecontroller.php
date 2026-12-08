<?php

namespace app\controllers;

use app\models\Animaleriemodels;
use Flight;
use flight\Engine;
use flight\net\Request;

class Animaleriecontroller
{
    protected Animaleriemodels $model;
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
        $this->model = new Animaleriemodels(Flight::db());
    }

    public function insertdonnees()
    {
        $data = Flight::request()->data->getData();
        $this->model->InsertDonnees($data);
        Flight::redirect('/insert');
    }

    public function getAllproduct()
    {
        $parPage = 5;
        $page = Flight::request()->query->page ?? 1;
        $page = (int) $page;

        if ($page < 1) {
            $page = 1;
        }

        $total = $this->model->countProducts();
        $totalPages = (int) (($total + $parPage - 1) / $parPage);

        if ($totalPages < 1) {
            $totalPages = 1;
        }

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * $parPage;
        $produits = $this->model->paginateProducts($parPage, $debut);

        Flight::render('ListeProduit', [
            'products' => $produits,
            'page' => $page,
            'totalPages' => $totalPages,
            'url' => '/produit',
        ]);
    }

    public function getProductByCategory($categoryId)
    {
        $parPage = 5;
        $page = Flight::request()->query->page ?? 1;
        $page = (int) $page;

        if ($page < 1) {
            $page = 1;
        }

        $total = $this->model->countProductsByCategory($categoryId);
        $totalPages = (int) (($total + $parPage - 1) / $parPage);

        if ($totalPages < 1) {
            $totalPages = 1;
        }

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * $parPage;
        $produits = $this->model->paginateProductsByCategory(
            $categoryId,
            $parPage,
            $debut
        );

        Flight::render('ListeProduit', [
            'products' => $produits,
            'page' => $page,
            'totalPages' => $totalPages,
            'url' => '/categorie/' . $categoryId,
        ]);
    }

    public function getAllcategories()
    {
        $categories = $this->model->Allcategories();
        Flight::render('accueil', [
            'categories' => $categories,
            'user' => $_SESSION['user'] ?? null,
        ]);
    }

    /*public static function TrajetRentableParJour()
    {
        $trajetR = new Cooperativemodels(Flight::db());
        $TrajetRentable = $trajetR->TrajetRentableParJour();
        return $TrajetRentable;
    }*/

    public function VoitureDisp()
    {
        $request = Flight::request();
        $daty = $request->query->daty ?? null;

        if (!$daty) {
            // pas de redirect, on affiche juste la page vide
            Flight::render('Voituredispo', [
                'VD' => [],
            ]);
            return;
        } else {
            $val = $this->model->VoitureDispo($daty);
            Flight::render('Voituredispo', [
                'VD' => $val,
                'daty' => $daty,
            ]);
        }
    }



    public function getListV()
    {
        $request = Flight::request();
        $daty = $request->query->daty ?? null;

        if (!$daty) {
            // pas de redirect, on affiche juste la page vide
            Flight::render('ListevoitureParJ', [
                'listevoiture' => [],
            ]);
            return;
        } else {
            $listevoiture = $this->model->getvoitureParj($daty);
            Flight::render('ListevoitureParJ', [
                'listevoiture' => $listevoiture,
                'daty' => $daty,
            ]);
        }

    }

    public function Benefice()
    {
        $listebenefic = $this->model->Montantbenefic();
        Flight::render('BeneficeVoiture', [
            'listebenefic' => $listebenefic,
        ]);
    }

    public function BeneficeJournaliere()
    {
        $listebenefic = $this->model->MontantbeneficParJ();

        Flight::render('BeneficeJour', [
            'listebenefic' => $listebenefic,
        ]);
    }

    public function getClients()
    {
        $parPage = 5;
        $page = Flight::request()->query->page ?? 1;
        $page = (int) $page;

        if ($page < 1) {
            $page = 1;
        }

        $total = $this->model->countClients();
        $totalPages = (int) (($total + $parPage - 1) / $parPage);

        if ($totalPages < 1) {
            $totalPages = 1;
        }

        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * $parPage;
        $clients = $this->model->paginateClients($parPage, $debut);

        Flight::render('ListeClients', [
            'clients' => $clients,
            'page' => $page,
            'totalPages' => $totalPages,
            'url' => '/clients',
        ]);
    }

    public function getClientDetail($id)
    {
        $client = $this->model->getClientById($id);

        if (!$client) {
            $html = $this->app->view()->fetch('ClientNotFound', [
                'id' => $id,
            ]);

            Flight::halt(404, $html);
            return;
        }

        $ventes = $this->model->getSalesByClient($id);

        Flight::render('DetailClient', [
            'client' => $client,
            'ventes' => $ventes,
        ]);
    }
}
