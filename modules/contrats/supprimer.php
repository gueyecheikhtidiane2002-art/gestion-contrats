<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]); // Seul l'administrateur peut supprimer (séparation des tâches)

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id");
$stmt->execute([':id' => $id]);
$contrat = $stmt->fetch();

if (!$contrat) {
    header("Location: liste.php");
    exit;
}

// ---- Confirmation explicite par formulaire POST avant toute suppression ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $pdo->prepare("DELETE FROM contrats WHERE id_contrat = :id");
    $del->execute([':id' => $id]);

    journaliser($pdo, 'SUPPRESSION_CONTRAT', 'contrats', $id, "Suppression du contrat " . $contrat['reference'] . " (" . $contrat['titre'] . ")");

    header("Location: liste.php?succes=suppression");
    exit;
}

$titrePage = "Supprimer un contrat";
include __DIR__ . '/../../includes/header.php';
?>

<div class="card p-4">
  <h5 class="text-danger mb-3"><i class="bi bi-exclamation-triangle"></i> Confirmer la suppression</h5>
  <p>Vous êtes sur le point de supprimer définitivement le contrat suivant :</p>
  <ul>
    <li><strong>Référence :</strong> <?php echo e($contrat['reference']); ?></li>
    <li><strong>Titre :</strong> <?php echo e($contrat['titre']); ?></li>
    <li><strong>Montant :</strong> <?php echo number_format($contrat['montant'], 0, ',', ' '); ?> <?php echo e($contrat['devise']); ?></li>
  </ul>
  <p class="text-danger small">Cette action supprimera également tous les risques et documents liés à ce contrat. Elle est irréversible.</p>

  <form method="POST" class="d-flex gap-2">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Confirmer la suppression</button>
    <a href="voir.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary">Annuler</a>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
