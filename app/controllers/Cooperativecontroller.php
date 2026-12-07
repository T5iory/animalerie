<?php

namespace app\controllers;

use app\models\Cooperativemodels;
use Flight;
use flight\Engine;
use flight\net\Request;

class Cooperativecontroller
{
    protected Cooperativemodels $model;
    protected Engine $app;

    public function __construct($app)
    {
        $this->app = $app;
        $this->model = new Cooperativemodels(Flight::db());
    }

    public function insertdonnees()
    {
        $data = Flight::request()->data->getData();
        $this->model->InsertDonnees($data);
        Flight::redirect('/insert');
    }

    public static function TrajetRentableParJour()
    {
        $trajetR = new Cooperativemodels(Flight::db());
        $TrajetRentable = $trajetR->TrajetRentableParJour();
        return $TrajetRentable;
    }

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


}
