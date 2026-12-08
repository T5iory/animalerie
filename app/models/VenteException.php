<?php

namespace app\models;

/**
 * Refus métier lors d'une vente (stock insuffisant, article retiré…).
 * Son message est destiné à l'utilisateur : il est clair et sans détail technique.
 */
class VenteException extends \RuntimeException
{
}
