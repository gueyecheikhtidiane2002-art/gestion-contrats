<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id");
$stmt->execute([':id' => $id]);
$contrat = $stmt->fetch();

if (!$contrat) {
    header("Location: liste.php");
    exit;
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = nettoyer($_POST['titre'] ?? '');
    $description = nettoyer($_POST['description'] ?? '');
    $id_client = nettoyer($_POST['id_client'] ?? '');
    $id_type = nettoyer($_POST['id_type'] ?? '');
    $id_responsable = nettoyer($_POST['id_responsable'] ?? '');
    $date_debut = nettoyer($_POST['date_debut'] ?? '');
    $date_fin = nettoyer($_POST['date_fin'] ?? '');
    $montant = nettoyer($_POST['montant'] ?? '');
    $devise = nettoyer($_POST['devise'] ?? 'FCFA');
    $statut = nettoyer($_POST['statut'] ?? '');
    $niveau_risque = nettoyer($_POST['niveau_risque_global'] ?? '');

    // ---------------- Validation côté serveur ----------------
    if ($titre === '') $erreurs[] = "Le titre est obligatoire.";
    if (!ctype_digit($id_client)) $erreurs[] = "Le client est obligatoire.";
    if (!ctype_digit($id_type)) $erreurs[] = "Le type de contrat est obligatoire.";
    if (!ctype_digit($id_responsable)) $erreurs[] = "Le responsable est obligatoire.";
    if ($date_debut === '' || $date_fin === '') {
        $erreurs[] = "Les dates sont obligatoires.";
    } elseif ($date_fin <= $date_debut) {
        $erreurs[] = "La date de fin doit être postérieure à la date de début.";
    }
    if (!is_numeric($montant) || (float) $montant <= 0) $erreurs[] = "Le montant doit être positif.";

    if (empty($erreurs)) {
        $sql = "UPDATE contrats SET
                    titre = :titre, description = :description, id_client = :id_client,
                    id_type = :id_type, id_responsable = :id_responsable,
                    date_debut = :date_debut, date_fin = :date_fin,
                    montant = :montant, devise = :devise, statut = :statut,
                    niveau_risque_global = :niveau_risque
                WHERE id_contrat = :id";
        $upd = $pdo->prepare($sql);
        $upd->execute([
            ':titre' => $titre, ':description' => $description, ':id_client' => $id_client,
            ':id_type' => $id_type, ':id_responsable' => $id_responsable,
            ':date_debut' => $date_debut, ':date_fin' => $date_fin,
            ':montant' => $montant, ':devise' => $devise ?: 'FCFA', ':statut' => $statut,
            ':niveau_risque' => $niveau_risque, ':id' => $id
        ]);

        journaliser($pdo, 'MODIFICATION_CONTRAT', 'contrats', $id, "Modification du contrat " . $contrat['reference']);
        header("Location: voir.php?id=$id&succes=modification");
        exit;
    }
    // Recharger les valeurs saisies dans le formulaire en cas d'erreur
    $contrat = array_merge($contrat, compact('titre','description','id_client','id_type','id_responsable','date_debut','date_fin','montant','devise','statut') , ['niveau_risque_global' => $niveau_risque]);
}

$clients = $pdo->query("SELECT * FROM clients ORDER BY nom_client")->fetchAll();
$types = $pdo->query("SELECT * FROM types_contrats ORDER BY libelle")->fetchAll();
$utilisateurs = $pdo->query("SELECT * FROM utilisateurs WHERE statut = 'Actif' ORDER BY nom")->fetchAll();

$titrePage = "Modifier le contrat " . $contrat['reference'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="card p-4">
  <h5 class="mb-4">Modifier le contrat <?php echo e($contrat['reference']); ?></h5>

  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>' . e($err) . '</li>'; ?></ul>
    </div>
  <?php endif; ?>

  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-8">
      <label class="form-label">Titre du contrat *</label>
      <input type="text" name="titre" class="form-control" required value="<?php echo e($contrat['titre']); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Montant *</label>
      <div class="input-group">
        <input type="number" step="0.01" min="1" name="montant" class="form-control" required value="<?php echo e($contrat['montant']); ?>">
        <select name="devise" class="form-select" style="max-width:100px;">
          <?php foreach (['FCFA','EUR','USD'] as $d): ?>
            <option <?php echo $contrat['devise']===$d?'selected':''; ?>><?php echo $d; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="col-12">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" rows="3"><?php echo e($contrat['description']); ?></textarea>
    </div>

    <div class="col-md-4">
      <label class="form-label">Client *</label>
      <select name="id_client" class="form-select" required>
        <?php foreach ($clients as $cl): ?>
          <option value="<?php echo $cl['id_client']; ?>" <?php echo ($contrat['id_client']==$cl['id_client'])?'selected':''; ?>><?php echo e($cl['nom_client']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Type de contrat *</label>
      <select name="id_type" class="form-select" required>
        <?php foreach ($types as $t): ?>
          <option value="<?php echo $t['id_type']; ?>" <?php echo ($contrat['id_type']==$t['id_type'])?'selected':''; ?>><?php echo e($t['libelle']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Responsable *</label>
      <select name="id_responsable" class="form-select" required>
        <?php foreach ($utilisateurs as $u): ?>
          <option value="<?php echo $u['id_utilisateur']; ?>" <?php echo ($contrat['id_responsable']==$u['id_utilisateur'])?'selected':''; ?>><?php echo e($u['prenom'].' '.$u['nom']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Date de début *</label>
      <input type="date" name="date_debut" class="form-control" required value="<?php echo e($contrat['date_debut']); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Date de fin *</label>
      <input type="date" name="date_fin" class="form-control" required value="<?php echo e($contrat['date_fin']); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Statut</label>
      <select name="statut" class="form-select">
        <?php foreach (['Brouillon','Actif','En_attente','Expire','Resilie','Cloture'] as $s): ?>
          <option value="<?php echo $s; ?>" <?php echo $contrat['statut']===$s?'selected':''; ?>><?php echo str_replace('_',' ',$s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Niveau de risque global</label>
      <select name="niveau_risque_global" class="form-select">
        <?php foreach (['Faible','Moyen','Eleve','Critique'] as $r): ?>
          <option value="<?php echo $r; ?>" <?php echo $contrat['niveau_risque_global']===$r?'selected':''; ?>><?php echo $r; ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-12 d-flex gap-2 mt-4">
      <button type="submit" class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer les modifications</button>
      <a href="voir.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
