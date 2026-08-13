<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();
$erreurs = [];
$d = ['nom'=>'','prenom'=>'','email'=>'','id_role'=>ROLE_STANDARD,'statut'=>'Actif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) $d[$k] = nettoyer($_POST[$k] ?? $v);
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation_mot_de_passe'] ?? '';

    if ($d['nom'] === '' || $d['prenom'] === '') $erreurs[] = "Le nom et le prénom sont obligatoires.";
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erreurs[] = "Adresse email invalide.";
    if (strlen($mot_de_passe) < 8) $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
    if ($mot_de_passe !== $confirmation) $erreurs[] = "Les mots de passe ne correspondent pas.";
    if (!in_array((int) $d['id_role'], [ROLE_ADMIN, ROLE_AVANCE, ROLE_STANDARD], true)) $erreurs[] = "Rôle invalide.";

    // Vérifie l'unicité de l'email
    if (empty($erreurs)) {
        $verif = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = :email");
        $verif->execute([':email' => $d['email']]);
        if ($verif->fetchColumn() > 0) $erreurs[] = "Cette adresse email est déjà utilisée.";
    }

    if (empty($erreurs)) {
        // Hachage sécurisé du mot de passe (bcrypt via password_hash - exigence obligatoire)
        $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, id_role, statut)
                                VALUES (:nom, :prenom, :email, :mdp, :role, :statut)");
        $stmt->execute([
            ':nom' => $d['nom'], ':prenom' => $d['prenom'], ':email' => $d['email'],
            ':mdp' => $hash, ':role' => $d['id_role'], ':statut' => $d['statut'],
        ]);
        $idNouveau = $pdo->lastInsertId();
        journaliser($pdo, 'CREATION_UTILISATEUR', 'utilisateurs', $idNouveau, "Création de l'utilisateur " . $d['email'] . " (rôle : " . libelleRole((int)$d['id_role']) . ")");
        header("Location: liste.php?succes=1");
        exit;
    }
}

$titrePage = "Nouvel utilisateur";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-4">Créer un utilisateur</h5>
  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>
  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-6">
      <label class="form-label">Prénom *</label>
      <input type="text" name="prenom" class="form-control" required value="<?php echo e($d['prenom']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Nom *</label>
      <input type="text" name="nom" class="form-control" required value="<?php echo e($d['nom']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" required value="<?php echo e($d['email']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Rôle *</label>
      <select name="id_role" class="form-select" required>
        <option value="<?php echo ROLE_ADMIN; ?>" <?php echo $d['id_role']==ROLE_ADMIN?'selected':''; ?>>Administrateur</option>
        <option value="<?php echo ROLE_AVANCE; ?>" <?php echo $d['id_role']==ROLE_AVANCE?'selected':''; ?>>Utilisateur avancé</option>
        <option value="<?php echo ROLE_STANDARD; ?>" <?php echo $d['id_role']==ROLE_STANDARD?'selected':''; ?>>Utilisateur standard</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Mot de passe *</label>
      <input type="password" name="mot_de_passe" class="form-control" required minlength="8">
      <div class="form-text">8 caractères minimum.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Confirmation du mot de passe *</label>
      <input type="password" name="confirmation_mot_de_passe" class="form-control" required minlength="8">
    </div>
    <div class="col-md-6">
      <label class="form-label">Statut</label>
      <select name="statut" class="form-select">
        <option <?php echo $d['statut']==='Actif'?'selected':''; ?>>Actif</option>
        <option <?php echo $d['statut']==='Inactif'?'selected':''; ?>>Inactif</option>
      </select>
    </div>
    <div class="col-12 d-flex gap-2 mt-3">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Créer l'utilisateur</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
