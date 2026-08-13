<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT r.*, c.reference FROM risques r JOIN contrats c ON c.id_contrat = r.id_contrat WHERE r.id_risque = :id");
$stmt->execute([':id' => $id]);
$risque = $stmt->fetch();
if (!$risque) { header("Location: liste.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $pdo->prepare("DELETE FROM risques WHERE id_risque = :id");
    $del->execute([':id' => $id]);
    journaliser($pdo, 'SUPPRESSION_RISQUE', 'risques', $id, "Suppression d'un risque du contrat " . $risque['reference']);
    header("Location: liste.php?succes=1");
    exit;
}

$titrePage = "Supprimer un risque";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="text-danger mb-3"><i class="bi bi-exclamation-triangle"></i> Confirmer la suppression</h5>
  <p>Supprimer ce risque lié au contrat <strong><?php echo e($risque['reference']); ?></strong> ?</p>
  <p class="text-muted small"><?php echo e($risque['description']); ?></p>
  <form method="POST" class="d-flex gap-2">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <button class="btn btn-danger"><i class="bi bi-trash"></i> Confirmer</button>
    <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
