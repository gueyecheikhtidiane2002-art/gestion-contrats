<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM clients WHERE id_client = :id");
$stmt->execute([':id' => $id]);
$client = $stmt->fetch();
if (!$client) { header("Location: liste.php"); exit; }

// Empêche la suppression d'un client encore lié à des contrats (intégrité référentielle)
$nbContrats = $pdo->prepare("SELECT COUNT(*) FROM contrats WHERE id_client = :id");
$nbContrats->execute([':id' => $id]);
$nbContrats = $nbContrats->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($nbContrats > 0) {
        header("Location: liste.php?erreur=lie");
        exit;
    }
    $del = $pdo->prepare("DELETE FROM clients WHERE id_client = :id");
    $del->execute([':id' => $id]);
    journaliser($pdo, 'SUPPRESSION_CLIENT', 'clients', $id, "Suppression du client " . $client['nom_client']);
    header("Location: liste.php?succes=1");
    exit;
}

$titrePage = "Supprimer un client";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="text-danger mb-3"><i class="bi bi-exclamation-triangle"></i> Confirmer la suppression</h5>
  <p>Supprimer définitivement le client <strong><?php echo e($client['nom_client']); ?></strong> ?</p>
  <?php if ($nbContrats > 0): ?>
    <div class="alert alert-warning">Ce client est lié à <?php echo $nbContrats; ?> contrat(s). La suppression est impossible tant que ces contrats existent.</div>
    <a href="liste.php" class="btn btn-outline-secondary">Retour</a>
  <?php else: ?>
    <form method="POST" class="d-flex gap-2">
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <button class="btn btn-danger"><i class="bi bi-trash"></i> Confirmer</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </form>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
