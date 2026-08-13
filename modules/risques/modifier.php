<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT r.*, c.reference, c.titre AS contrat_titre FROM risques r JOIN contrats c ON c.id_contrat = r.id_contrat WHERE r.id_risque = :id");
$stmt->execute([':id' => $id]);
$risque = $stmt->fetch();
if (!$risque) { header("Location: liste.php"); exit; }

$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categorie_risque = nettoyer($_POST['categorie_risque'] ?? '');
    $description = nettoyer($_POST['description'] ?? '');
    $probabilite = nettoyer($_POST['probabilite'] ?? '');
    $impact = nettoyer($_POST['impact'] ?? '');
    $mesures_mitigation = nettoyer($_POST['mesures_mitigation'] ?? '');
    $date_evaluation = nettoyer($_POST['date_evaluation'] ?? '');

    if ($description === '') $erreurs[] = "La description est obligatoire.";
    if (!ctype_digit($probabilite) || $probabilite < 1 || $probabilite > 5) $erreurs[] = "Probabilité entre 1 et 5 requise.";
    if (!ctype_digit($impact) || $impact < 1 || $impact > 5) $erreurs[] = "Impact entre 1 et 5 requis.";

    if (empty($erreurs)) {
        $upd = $pdo->prepare("UPDATE risques SET categorie_risque=:cat, description=:d, probabilite=:p, impact=:i, mesures_mitigation=:m, date_evaluation=:date WHERE id_risque=:id");
        $upd->execute([':cat'=>$categorie_risque, ':d'=>$description, ':p'=>$probabilite, ':i'=>$impact, ':m'=>$mesures_mitigation, ':date'=>$date_evaluation, ':id'=>$id]);
        journaliser($pdo, 'MODIFICATION_RISQUE', 'risques', $id, "Modification du risque sur le contrat " . $risque['reference']);
        header("Location: ../contrats/voir.php?id=" . $risque['id_contrat'] . "&succes=modification");
        exit;
    }
    $risque = array_merge($risque, compact('categorie_risque','description','probabilite','impact','mesures_mitigation','date_evaluation'));
}

$titrePage = "Modifier le risque";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-1">Modifier le risque</h5>
  <p class="text-muted small mb-4">Contrat : <strong><?php echo e($risque['reference']); ?></strong> — <?php echo e($risque['contrat_titre']); ?></p>

  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>

  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-4">
      <label class="form-label">Catégorie *</label>
      <select name="categorie_risque" class="form-select" required>
        <?php foreach (['Financier','Juridique','Operationnel','Conformite','Reputation','Autre'] as $c): ?>
          <option value="<?php echo $c; ?>" <?php echo $risque['categorie_risque']===$c?'selected':''; ?>><?php echo $c; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Probabilité (1-5) *</label>
      <input type="number" name="probabilite" min="1" max="5" class="form-control" required value="<?php echo e($risque['probabilite']); ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Impact (1-5) *</label>
      <input type="number" name="impact" min="1" max="5" class="form-control" required value="<?php echo e($risque['impact']); ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Description *</label>
      <textarea name="description" class="form-control" rows="3" required><?php echo e($risque['description']); ?></textarea>
    </div>
    <div class="col-12">
      <label class="form-label">Mesures de mitigation</label>
      <textarea name="mesures_mitigation" class="form-control" rows="2"><?php echo e($risque['mesures_mitigation']); ?></textarea>
    </div>
    <div class="col-md-4">
      <label class="form-label">Date d'évaluation *</label>
      <input type="date" name="date_evaluation" class="form-control" required value="<?php echo e($risque['date_evaluation']); ?>">
    </div>
    <div class="col-12 d-flex gap-2 mt-2">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer</button>
      <a href="../contrats/voir.php?id=<?php echo $risque['id_contrat']; ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
