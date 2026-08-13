<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();

$recherche = nettoyer($_GET['recherche'] ?? '');
$filtreAction = nettoyer($_GET['action_type'] ?? '');

$conditions = [];
$parametres = [];
if ($recherche !== '') {
    $conditions[] = "(a.details LIKE :r OR a.entite_concernee LIKE :r2 OR u.email LIKE :r3)";
    $parametres[':r'] = "%$recherche%"; $parametres[':r2'] = "%$recherche%"; $parametres[':r3'] = "%$recherche%";
}
if ($filtreAction !== '') {
    $conditions[] = "a.action = :action";
    $parametres[':action'] = $filtreAction;
}
$whereSql = count($conditions) ? "WHERE " . implode(' AND ', $conditions) : "";

$total = $pdo->prepare("SELECT COUNT(*) FROM journal_audit a LEFT JOIN utilisateurs u ON u.id_utilisateur = a.id_utilisateur $whereSql");
$total->execute($parametres);
$total = $total->fetchColumn();
$pagination = paginer($total);

$stmt = $pdo->prepare("SELECT a.*, u.nom, u.prenom, u.email
                        FROM journal_audit a
                        LEFT JOIN utilisateurs u ON u.id_utilisateur = a.id_utilisateur
                        $whereSql
                        ORDER BY a.date_action DESC
                        LIMIT :limite OFFSET :offset");
foreach ($parametres as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limite', $pagination['parPage'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$journal = $stmt->fetchAll();

$actionsDistinctes = $pdo->query("SELECT DISTINCT action FROM journal_audit ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);

$titrePage = "Journal d'audit";
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0"><i class="bi bi-journal-check"></i> Journal d'audit horodaté (<?php echo $total; ?> événements)</h5>
</div>

<div class="card p-3 mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-6">
      <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Détails, entité ou email utilisateur..." value="<?php echo e($recherche); ?>">
    </div>
    <div class="col-md-3">
      <select name="action_type" class="form-select form-select-sm">
        <option value="">Toutes les actions</option>
        <?php foreach ($actionsDistinctes as $a): ?>
          <option value="<?php echo e($a); ?>" <?php echo $filtreAction===$a?'selected':''; ?>><?php echo e($a); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-1">
      <button class="btn btn-sm btn-accent w-100"><i class="bi bi-search"></i> Filtrer</button>
      <a href="liste.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle small">
      <thead><tr><th>Date / Heure</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>Détails</th><th>IP</th></tr></thead>
      <tbody>
        <?php if (empty($journal)): ?><tr><td colspan="6" class="text-center text-muted py-4">Aucun événement.</td></tr><?php endif; ?>
        <?php foreach ($journal as $j): ?>
          <tr>
            <td><?php echo date('d/m/Y H:i:s', strtotime($j['date_action'])); ?></td>
            <td><?php echo $j['email'] ? e($j['prenom'].' '.$j['nom']) : '<span class="text-muted">Système / inconnu</span>'; ?></td>
            <td><span class="badge bg-secondary"><?php echo e($j['action']); ?></span></td>
            <td><?php echo e($j['entite_concernee']); ?> <?php echo $j['id_entite'] ? '#'.$j['id_entite'] : ''; ?></td>
            <td><?php echo e($j['details']); ?></td>
            <td><?php echo e($j['adresse_ip']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="p-3">
    <?php afficherPagination($pagination, 'liste.php?' . http_build_query(array_diff_key($_GET, ['page' => '']))); ?>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
