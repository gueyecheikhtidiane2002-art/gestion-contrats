<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['id_utilisateur'])) {
    $database = new Database();
    $pdo = $database->getConnection();
    journaliser($pdo, 'DECONNEXION', 'utilisateurs', $_SESSION['id_utilisateur'], 'Déconnexion explicite');
}

// Déconnexion explicite : destruction complète de la session (exigence du cahier des charges)
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

header("Location: index.php?logout=1");
exit;
