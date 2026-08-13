<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();
$erreurs = [];
$d = ['nom_client'=>'','type_client'=>'Entreprise','email'=>'','telephone'=>'','adresse'=>'','ninea_nif'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) $d[$k] = nettoyer($_POST[$k] ?? $v);

    if ($d['nom_client'] === '') $erreurs[] = "Le nom du client est obligatoire.";
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erreurs[] = "L'adresse email n'est pas valide.";
    if (!in_array($d['type_client'], ['Entreprise','Particulier','Administration'], true)) $erreurs[] = "Type de client invalide.";

    if (empty($erreurs)) {
        $stmt = $pdo->prepare("INSERT INTO clients (nom_client, type_client, email, telephone, adresse, ninea_nif)
                                VALUES (:nom_client, :type_client, :email, :telephone, :adresse, :ninea_nif)");
        $stmt->execute($d);
        $idNouveau = $pdo->lastInsertId();
        journaliser($pdo, 'CREATION_CLIENT', 'clients', $idNouveau, "Création du client " . $d['nom_client']);
        header("Location: liste.php?succes=1");
        exit;
    }
}

$titrePage = "Nouveau client";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-4">Ajouter un client</h5>
  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>
  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-6">
      <label class="form-label">Nom du client *</label>
      <input type="text" name="nom_client" class="form-control" required value="<?php echo e($d['nom_client']); ?>">
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Type de client *</label>
      <select name="type_client" class="form-select" required>
        <?php foreach (['Entreprise','Particulier','Administration'] as $t): ?>
          <option value="<?php echo $t; ?>" <?php echo $d['type_client']===$t?'selected':''; ?>><?php echo $t; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?php echo e($d['email']); ?>">
      <div class="invalid-feedback">Email invalide.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Téléphone</label>
      <input type="text" name="telephone" class="form-control" value="<?php echo e($d['telephone']); ?>">
    </div>
    <div class="col-md-8">
      <label class="form-label">Adresse</label>
      <input type="text" name="adresse" class="form-control" value="<?php echo e($d['adresse']); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">NINEA / NIF</label>
      <input type="text" name="ninea_nif" class="form-control" value="<?php echo e($d['ninea_nif']); ?>">
    </div>
    <div class="col-12 d-flex gap-2 mt-3">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
