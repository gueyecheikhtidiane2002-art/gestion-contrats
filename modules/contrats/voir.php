<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT c.*, cl.nom_client, cl.email AS client_email, cl.telephone AS client_tel,
                               tc.libelle AS type_libelle, u.nom AS resp_nom, u.prenom AS resp_prenom
                        FROM contrats c
                        JOIN clients cl ON cl.id_client = c.id_client
                        JOIN types_contrats tc ON tc.id_type = c.id_type
                        JOIN utilisateurs u ON u.id_utilisateur = c.id_responsable
                        WHERE c.id_contrat = :id");
$stmt->execute([':id' => $id]);
$contrat = $stmt->fetch();

if (!$contrat) {
    header("Location: liste.php");
    exit;
}

$stmtRisques = $pdo->prepare("SELECT r.*, u.nom AS eval_nom, u.prenom AS eval_prenom
                               FROM risques r
                               JOIN utilisateurs u ON u.id_utilisateur = r.id_evaluateur
                               WHERE r.id_contrat = :id
                               ORDER BY r.score_risque DESC");
$stmtRisques->execute([':id' => $id]);
$risques = $stmtRisques->fetchAll();

$titrePage = "Contrat " . $contrat['reference'];
include __DIR__ . '/../../includes/header.php';
?>

<?php if (isset($_GET['succes'])): ?>
  <div class="alert alert-success alert-auto-dismiss">
    <?php echo $_GET['succes'] === 'creation' ? 'Contrat créé avec succès.' : 'Contrat modifié avec succès.'; ?>
  </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0"><?php echo e($contrat['reference']); ?> — <?php echo e($contrat['titre']); ?></h5>
  <div class="d-flex gap-2">
    <a href="export_pdf.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a>
    <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
      <a href="modifier.php?id=<?php echo $id; ?>" class="btn btn-accent btn-sm"><i class="bi bi-pencil"></i> Modifier</a>
      <a href="../risques/ajouter.php?id_contrat=<?php echo $id; ?>" class="btn btn-outline-danger btn-sm"><i class="bi bi-exclamation-triangle"></i> Ajouter un risque</a>
    <?php endif; ?>
    <a href="liste.php" class="btn btn-outline-secondary btn-sm">Retour</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="card p-4 mb-3">
      <h6 class="text-muted mb-3">Informations générales</h6>
      <div class="row">
        <div class="col-sm-6 mb-2"><strong>Statut :</strong> <?php echo badgeStatut($contrat['statut']); ?></div>
        <div class="col-sm-6 mb-2"><strong>Risque global :</strong> <?php echo badgeRisque($contrat['niveau_risque_global']); ?></div>
        <div class="col-sm-6 mb-2"><strong>Type :</strong> <?php echo e($contrat['type_libelle']); ?></div>
        <div class="col-sm-6 mb-2"><strong>Montant :</strong> <?php echo number_format($contrat['montant'],0,',',' '); ?> <?php echo e($contrat['devise']); ?></div>
        <div class="col-sm-6 mb-2"><strong>Date de début :</strong> <?php echo date('d/m/Y', strtotime($contrat['date_debut'])); ?></div>
        <div class="col-sm-6 mb-2"><strong>Date de fin :</strong> <?php echo date('d/m/Y', strtotime($contrat['date_fin'])); ?></div>
        <div class="col-sm-6 mb-2"><strong>Responsable :</strong> <?php echo e($contrat['resp_prenom'].' '.$contrat['resp_nom']); ?></div>
        <div class="col-sm-6 mb-2"><strong>Créé le :</strong> <?php echo date('d/m/Y H:i', strtotime($contrat['created_at'])); ?></div>
      </div>
      <?php if ($contrat['description']): ?>
        <hr><strong>Description :</strong>
        <p class="mb-0"><?php echo nl2br(e($contrat['description'])); ?></p>
      <?php endif; ?>
    </div>

    <div class="card p-4">
      <h6 class="text-muted mb-3"><i class="bi bi-exclamation-triangle"></i> Analyse des risques associés (<?php echo count($risques); ?>)</h6>
      <?php if (empty($risques)): ?>
        <p class="text-muted small">Aucun risque n'a encore été évalué pour ce contrat.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm">
            <thead><tr><th>Catégorie</th><th>Description</th><th>Proba.</th><th>Impact</th><th>Score</th><th>Mesures</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($risques as $r): ?>
                <tr>
                  <td><?php echo e($r['categorie_risque']); ?></td>
                  <td class="small"><?php echo e($r['description']); ?></td>
                  <td><?php echo (int) $r['probabilite']; ?>/5</td>
                  <td><?php echo (int) $r['impact']; ?>/5</td>
                  <td><strong><?php echo (int) $r['score_risque']; ?>/25</strong></td>
                  <td class="small"><?php echo e($r['mesures_mitigation']); ?></td>
                  <td>
                    <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
                    <a href="../risques/modifier.php?id=<?php echo $r['id_risque']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card p-4">
      <h6 class="text-muted mb-3">Client</h6>
      <p class="mb-1"><strong><?php echo e($contrat['nom_client']); ?></strong></p>
      <?php if ($contrat['client_email']): ?><p class="mb-1 small"><i class="bi bi-envelope"></i> <?php echo e($contrat['client_email']); ?></p><?php endif; ?>
      <?php if ($contrat['client_tel']): ?><p class="mb-1 small"><i class="bi bi-telephone"></i> <?php echo e($contrat['client_tel']); ?></p><?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
