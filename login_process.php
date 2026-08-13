<?php
/**
 * login_process.php
 * ------------------------------------------------------------
 * Authentification sécurisée :
 *  - requête préparée PDO (anti injection SQL)
 *  - vérification du mot de passe avec password_verify()
 *  - régénération de l'ID de session (anti session fixation)
 *  - journalisation de la tentative dans le journal d'audit
 * ------------------------------------------------------------
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$email = nettoyer($_POST['email'] ?? '');
$mot_de_passe = $_POST['mot_de_passe'] ?? '';

if (empty($email) || empty($mot_de_passe)) {
    header("Location: index.php?erreur=1");
    exit;
}

$database = new Database();
$pdo = $database->getConnection();

// Requête préparée : aucune concaténation de variable dans le SQL
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$utilisateur = $stmt->fetch();

if (!$utilisateur || !password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
    // On journalise aussi les échecs de connexion (traçabilité / audit SI)
    journaliser($pdo, 'CONNEXION_ECHEC', 'utilisateurs', null, "Tentative échouée pour l'email : $email");
    header("Location: index.php?erreur=1");
    exit;
}

if ($utilisateur['statut'] !== 'Actif') {
    header("Location: index.php?inactif=1");
    exit;
}

// Régénération de l'identifiant de session (protection contre la fixation de session)
session_regenerate_id(true);

$_SESSION['id_utilisateur'] = $utilisateur['id_utilisateur'];
$_SESSION['nom'] = $utilisateur['nom'];
$_SESSION['prenom'] = $utilisateur['prenom'];
$_SESSION['email'] = $utilisateur['email'];
$_SESSION['id_role'] = (int) $utilisateur['id_role'];
$_SESSION['derniere_activite'] = time();

// Mise à jour de la date de dernière connexion
$maj = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id_utilisateur = :id");
$maj->execute([':id' => $utilisateur['id_utilisateur']]);

journaliser($pdo, 'CONNEXION', 'utilisateurs', $utilisateur['id_utilisateur'], 'Connexion réussie');

header("Location: dashboard.php");
exit;
