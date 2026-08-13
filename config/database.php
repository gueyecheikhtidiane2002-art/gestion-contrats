<?php
/**
 * config/database.php
 * ------------------------------------------------------------
 * Connexion PDO sécurisée à la base MySQL via XAMPP.
 * Utilise des requêtes préparées PDO partout dans l'application
 * (protection contre les injections SQL - exigence du cahier des charges).
 * ------------------------------------------------------------
 */

class Database
{
    // ---- Paramètres de connexion (XAMPP par défaut) ----
    private $host = "localhost";
    private $db_name = "gestion_contrats";
    private $username = "root";
    private $password = "";      // Par défaut XAMPP : mot de passe vide
    private $charset = "utf8mb4";

    public $conn;

    /**
     * Retourne une connexion PDO active.
     */
    public function getConnection()
    {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // remonte les erreurs SQL
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // tableaux associatifs
                PDO::ATTR_EMULATE_PREPARES   => false,                 // vraies requêtes préparées natives
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // En production, ne jamais afficher le message brut à l'utilisateur.
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }

        return $this->conn;
    }
}
