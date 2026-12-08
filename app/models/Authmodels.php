<?php

namespace app\models;

class Authmodels
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function emailExiste($email)
    {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        return $stmt->fetch() !== false;
    }

    public function inscrire($nom, $email, $passwordHash)
    {
        $sql = "INSERT INTO users (nom, email, password_hash, role)
            VALUES (?, ?, ?, 'vendeur')";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$nom, $email, $passwordHash]);
    }

    public function trouverParEmail($email)
    {
        $sql = "SELECT id, nom, email, password_hash, role
            FROM users
            WHERE email = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);
        return $stmt->fetch();
    }
}
