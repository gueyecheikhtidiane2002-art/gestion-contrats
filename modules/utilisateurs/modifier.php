<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id]);
$utilisateur = $stmt->fetch();
if (!$utilisateur) { header("Location: liste.php"); exit; }

$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = nettoyer($_POST['nom'] ?? '');
    $prenom = nettoyer($_POST['prenom'] ?? '');
    $email = nettoyer($_POST['email'] ?? '');
    $id_role = nettoyer($_POST['id_role'] ?? '');
    $statut = nettoyer($_POST['statut'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation_mot_de_passe'] ?? '';

    if ($nom === '' || $prenom === '') $erreurs[] = "Nom et prénom obligatoires.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = "Email invalide.";
    if (!in_array((int) $id_role, [ROLE_ADMIN, ROLE_AVANCE, ROLE_STANDARD], true)) $erreurs[] = "Rôle invalide.";
    if ($mot_de_passe !== '') {
        if (strlen($mot_de_passe) < 8) $erreurs[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        if ($mot_de_passe !== $confirmation) $erreurs[] = "Les mots de passe ne correspondent pas.";
    }
    // Un admin ne doit pas pouvoir se retirer lui-même ses droits d'admin par erreur
    if ($id == $_SESSION['id_utilisateur'] && (int) $id_role !== ROLE_ADMIN) {
        $erreurs[] = "Vous ne pouvez pas retirer vos propres droits d'administrateur.";
    }

    if (empty($erreurs)) {
        $verif = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id_utilisateur != :id");
        $verif->execute([':email' => $email, ':id' => $id]);
        if ($verif->fetchColumn() > 0) $erreurs[] = "Cette adresse email est déjà utilisée par un autre compte.";
    }

    if (empty($erreurs)) {
        if ($mot_de_passe !== '') {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE utilisateurs SET nom=:n, prenom=:p, email=:e, id_role=:r, statut=:s, mot_de_passe=:m WHERE id_utilisateur=:id");
            $upd->execute([':n'=>$nom, ':p'=>$prenom, ':e'=>$email, ':r'=>$id_role, ':s'=>$statut, ':m'=>$hash, ':id'=>$id]);
            journaliser($pdo, 'MODIFICATION_UTILISATEUR', 'utilisateurs', $id, "Modification (avec changement de mot de passe) de $email");
        } else {
            $upd = $pdo->prepare("UPDATE utilisateurs SET nom=:n, prenom=:p, email=:e, id_role=:r, statut=:s WHERE id_utilisateur=:id");
            $upd->execute([':n'=>$nom, ':p'=>$prenom, ':e'=>$email, ':r'=>$id_role, ':s'=>$statut, ':id'=>$id]);
            journaliser($pdo, 'MODIFICATION_UTILISATEUR', 'utilisateurs', $id, "Modification de $email");
        }
        header("Location: liste.php?succes=1");
        exit;
    }
    $utilisateur = array_merge($utilisateur, compact('nom','prenom','email','id_role','statut'));
}

$titrePage = "Modifier utilisateur";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-4">Modifier l'utilisateur</h5>
  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>
  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-6">
      <label class="form-label">Prénom *</label>
      <input type="text" name="prenom" class="form-control" required value="<?php echo e($utilisateur['prenom']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Nom *</label>
      <input type="text" name="nom" class="form-control" required value="<?php echo e($utilisateur['nom']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" required value="<?php echo e($utilisateur['email']); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Rôle *</label>
      <select name="id_role" class="form-select" required>
        <option value="<?php echo ROLE_ADMIN; ?>" <?php echo $utilisateur['id_role']==ROLE_ADMIN?'selected':''; ?>>Administrateur</option>
        <option value="<?php echo ROLE_AVANCE; ?>" <?php echo $utilisateur['id_role']==ROLE_AVANCE?'selected':''; ?>>Utilisateur avancé</option>
        <option value="<?php echo ROLE_STANDARD; ?>" <?php echo $utilisateur['id_role']==ROLE_STANDARD?'selected':''; ?>>Utilisateur standard</option>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Statut</label>
      <select name="statut" class="form-select">
        <option <?php echo $utilisateur['statut']==='Actif'?'selected':''; ?>>Actif</option>
        <option <?php echo $utilisateur['statut']==='Inactif'?'selected':''; ?>>Inactif</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Nouveau mot de passe</label>
      <input type="password" name="mot_de_passe" class="form-control" minlength="8">
      <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Confirmation</label>
      <input type="password" name="confirmation_mot_de_passe" class="form-control" minlength="8">
    </div>
    <div class="col-12 d-flex gap-2 mt-3">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
