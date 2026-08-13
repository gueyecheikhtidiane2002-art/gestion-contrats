<?php
/**
 * config/config.php
 * ------------------------------------------------------------
 * Configuration générale de l'application + sessions sécurisées
 * avec expiration automatique (exigence du cahier des charges).
 * ------------------------------------------------------------
 */

// Durée d'inactivité maximale avant déconnexion automatique (en secondes)
define('SESSION_TIMEOUT', 900); // 15 minutes

// ---- Paramètres de session sécurisés (à définir AVANT session_start) ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);   // cookie inaccessible en JS (anti XSS)
    ini_set('session.use_only_cookies', 1);
    // session.cookie_secure = 1 uniquement si vous êtes en HTTPS
    // ini_set('session.cookie_secure', 1);

    session_start();
}

// ---- Expiration automatique par inactivité ----
if (isset($_SESSION['derniere_activite']) && (time() - $_SESSION['derniere_activite'] > SESSION_TIMEOUT)) {
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "index.php?expire=1");
    exit;
}
$_SESSION['derniere_activite'] = time();

// ---- Constantes de rôles (correspondent aux id_role de la table roles) ----
define('ROLE_ADMIN', 1);
define('ROLE_AVANCE', 2);
define('ROLE_STANDARD', 3);

// ---- URL de base du projet (adapter le nom de dossier si besoin) ----
define('BASE_URL', '/gestion_contrats/');

// ---- Pagination par défaut ----
define('ELEMENTS_PAR_PAGE', 20);

// ---- Fuseau horaire ----
date_default_timezone_set('Africa/Dakar');

// ---- Affichage des erreurs (mettre à 0 en production) ----
error_reporting(E_ALL);
ini_set('display_errors', 1);
