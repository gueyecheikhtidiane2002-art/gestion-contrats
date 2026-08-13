<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id == $_SESSION['id_utilisateur']) {
    header("Location: liste.php?erreur=soi_meme");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id]);
$utilisateur = $stmt->fetch();
if (!$utilisateur) { header("Location: liste.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $del = $pdo->prepare("DELETE FROM utilisateurs WHERE id_utilisateur = :id");
    $del->execute([':id' => $id]);
    journaliser($pdo, 'SUPPRESSION_UTILISATEUR', 'utilisateurs', $id, "Suppression de l'utilisateur " . $utilisateur['email']);
    header("Location: liste.php?succes=1");
    exit;
}

$titrePage = "Supprimer un utilisateur";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="text-danger mb-3"><i class="bi bi-exclamation-triangle"></i> Confirmer la suppression</h5>
  <p>Supprimer définitivement l'utilisateur <strong><?php echo e($utilisateur['prenom'].' '.$utilisateur['nom']); ?></strong> (<?php echo e($utilisateur['email']); ?>) ?</p>
  <p class="text-muted small">Remarque : si cet utilisateur est responsable de contrats existants, la suppression sera refusée par la base de données (contrainte d'intégrité référentielle). Désactivez plutôt son compte dans ce cas.</p>
  <form method="POST" class="d-flex gap-2">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <button class="btn btn-danger"><i class="bi bi-trash"></i> Confirmer</button>
    <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
