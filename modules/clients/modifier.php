<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id_client = :id");
$stmt->execute([':id' => $id]);
$client = $stmt->fetch();
if (!$client) { header("Location: liste.php"); exit; }

$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_client = nettoyer($_POST['nom_client'] ?? '');
    $type_client = nettoyer($_POST['type_client'] ?? '');
    $email = nettoyer($_POST['email'] ?? '');
    $telephone = nettoyer($_POST['telephone'] ?? '');
    $adresse = nettoyer($_POST['adresse'] ?? '');
    $ninea_nif = nettoyer($_POST['ninea_nif'] ?? '');

    if ($nom_client === '') $erreurs[] = "Le nom du client est obligatoire.";
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = "Email invalide.";

    if (empty($erreurs)) {
        $upd = $pdo->prepare("UPDATE clients SET nom_client=:n, type_client=:t, email=:e, telephone=:tel, adresse=:a, ninea_nif=:nn WHERE id_client=:id");
        $upd->execute([':n'=>$nom_client, ':t'=>$type_client, ':e'=>$email, ':tel'=>$telephone, ':a'=>$adresse, ':nn'=>$ninea_nif, ':id'=>$id]);
        journaliser($pdo, 'MODIFICATION_CLIENT', 'clients', $id, "Modification du client $nom_client");
        header("Location: liste.php?succes=1");
        exit;
    }
    $client = array_merge($client, compact('nom_client','type_client','email','telephone','adresse','ninea_nif'));
}

$titrePage = "Modifier client";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-4">Modifier le client</h5>
  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>
  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-6">
      <label class="form-label">Nom du client *</label>
      <input type="text" name="nom_client" class="form-control" required value="<?php echo e($client['nom_client']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Type de client *</label>
      <select name="type_client" class="form-select" required>
        <?php foreach (['Entreprise','Particulier','Administration'] as $t): ?>
          <option value="<?php echo $t; ?>" <?php echo $client['type_client']===$t?'selected':''; ?>><?php echo $t; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?php echo e($client['email']); ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Téléphone</label>
      <input type="text" name="telephone" class="form-control" value="<?php echo e($client['telephone']); ?>">
    </div>
    <div class="col-md-8">
      <label class="form-label">Adresse</label>
      <input type="text" name="adresse" class="form-control" value="<?php echo e($client['adresse']); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">NINEA / NIF</label>
      <input type="text" name="ninea_nif" class="form-control" value="<?php echo e($client['ninea_nif']); ?>">
    </div>
    <div class="col-12 d-flex gap-2 mt-3">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
