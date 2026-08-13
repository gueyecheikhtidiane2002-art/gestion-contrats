<?php
/**
 * includes/auth_check.php
 * ------------------------------------------------------------
 * À inclure en tout début de chaque page protégée (après config.php).
 * Vérifie que l'utilisateur est connecté, sinon redirige vers le login.
 * ------------------------------------------------------------
 */

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: " . BASE_URL . "index.php?deconnecte=1");
    exit;
}

/**
 * Vérifie que l'utilisateur courant possède l'un des rôles autorisés.
 * Exemple d'utilisation : verifierRole([ROLE_ADMIN]);
 * Bloque l'accès (page 403) si le rôle ne correspond pas.
 */
function verifierRole(array $rolesAutorises)
{
    if (!in_array($_SESSION['id_role'], $rolesAutorises, true)) {
        http_response_code(403);
        echo "<div style='font-family:Arial;text-align:center;margin-top:80px;'>
                <h2>403 - Accès refusé</h2>
                <p>Vous n'avez pas les droits nécessaires pour accéder à cette page.</p>
                <a href='" . BASE_URL . "dashboard.php'>Retour au tableau de bord</a>
              </div>";
        exit;
    }
}
