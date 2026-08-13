<?php
require_once __DIR__ . '/config/config.php';

// Si déjà connecté, redirection directe vers le tableau de bord
if (isset($_SESSION['id_utilisateur'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion - Gestion des Contrats</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-card">
  <div class="row g-0">
    <div class="col-md-5 brand-side d-flex flex-column justify-content-center">
      <h1><i class="bi bi-file-earmark-text"></i> Gestion des Contrats</h1>
      <p class="mt-3">Plateforme de gestion des contrats et d'analyse des risques.</p>
      <p class="small opacity-75">Master 2 CCA - ESP Dakar<br>Projet n°64 - Audit des Systèmes d'Information</p>
    </div>
    <div class="col-md-7 form-side">
      <h4 class="mb-4">Connexion</h4>

      <?php if (isset($_GET['expire'])): ?>
        <div class="alert alert-warning">Votre session a expiré par inactivité. Veuillez vous reconnecter.</div>
      <?php endif; ?>
      <?php if (isset($_GET['deconnecte'])): ?>
        <div class="alert alert-info">Vous devez être connecté pour accéder à cette page.</div>
      <?php endif; ?>
      <?php if (isset($_GET['logout'])): ?>
        <div class="alert alert-success">Vous avez été déconnecté avec succès.</div>
      <?php endif; ?>
      <?php if (isset($_GET['erreur'])): ?>
        <div class="alert alert-danger">Email ou mot de passe incorrect.</div>
      <?php endif; ?>
      <?php if (isset($_GET['inactif'])): ?>
        <div class="alert alert-danger">Ce compte a été désactivé. Contactez un administrateur.</div>
      <?php endif; ?>

      <form action="login_process.php" method="POST" class="needs-validation" novalidate>
        <div class="mb-3">
          <label class="form-label">Adresse email</label>
          <input type="email" name="email" class="form-control" required autofocus>
          <div class="invalid-feedback">Veuillez saisir une adresse email valide.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Mot de passe</label>
          <input type="password" name="mot_de_passe" class="form-control" required minlength="6">
          <div class="invalid-feedback">Le mot de passe est requis (6 caractères minimum).</div>
        </div>
        <button type="submit" class="btn btn-accent w-100">Se connecter</button>
      </form>

      <hr>
      <p class="small text-muted mb-1">Comptes de démonstration (mot de passe : <code>Password123!</code>) :</p>
      <ul class="small text-muted">
        <li>admin@gestioncontrats.sn — Administrateur</li>
        <li>avance@gestioncontrats.sn — Utilisateur avancé</li>
        <li>standard@gestioncontrats.sn — Utilisateur standard</li>
      </ul>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/validation.js"></script>
</body>
</html>
