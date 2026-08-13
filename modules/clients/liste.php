<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

$recherche = nettoyer($_GET['recherche'] ?? '');
$filtreType = nettoyer($_GET['type_client'] ?? '');

$conditions = [];
$parametres = [];
if ($recherche !== '') {
    $conditions[] = "(nom_client LIKE :r OR email LIKE :r2 OR telephone LIKE :r3)";
    $parametres[':r'] = "%$recherche%"; $parametres[':r2'] = "%$recherche%"; $parametres[':r3'] = "%$recherche%";
}
if ($filtreType !== '') {
    $conditions[] = "type_client = :t";
    $parametres[':t'] = $filtreType;
}
$whereSql = count($conditions) ? "WHERE " . implode(' AND ', $conditions) : "";

$total = $pdo->prepare("SELECT COUNT(*) FROM clients $whereSql");
$total->execute($parametres);
$total = $total->fetchColumn();
$pagination = paginer($total);

$stmt = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM contrats ct WHERE ct.id_client = c.id_client) AS nb_contrats
                        FROM clients c $whereSql ORDER BY nom_client ASC LIMIT :limite OFFSET :offset");
foreach ($parametres as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limite', $pagination['parPage'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$clients = $stmt->fetchAll();

$titrePage = "Clients";
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Clients (<?php echo $total; ?>)</h5>
  <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
    <a href="ajouter.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg"></i> Nouveau client</a>
  <?php endif; ?>
</div>

<?php if (isset($_GET['succes'])): ?>
  <div class="alert alert-success alert-auto-dismiss">Opération effectuée avec succès.</div>
<?php endif; ?>

<div class="card p-3 mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-6">
      <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Nom, email ou téléphone..." value="<?php echo e($recherche); ?>">
    </div>
    <div class="col-md-3">
      <select name="type_client" class="form-select form-select-sm">
        <option value="">Tous types</option>
        <?php foreach (['Entreprise','Particulier','Administration'] as $t): ?>
          <option value="<?php echo $t; ?>" <?php echo $filtreType===$t?'selected':''; ?>><?php echo $t; ?></option>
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
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Nom</th><th>Type</th><th>Email</th><th>Téléphone</th><th>Contrats</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (empty($clients)): ?><tr><td colspan="6" class="text-center text-muted py-4">Aucun client trouvé.</td></tr><?php endif; ?>
        <?php foreach ($clients as $c): ?>
          <tr>
            <td><strong><?php echo e($c['nom_client']); ?></strong></td>
            <td><?php echo e($c['type_client']); ?></td>
            <td><?php echo e($c['email']); ?></td>
            <td><?php echo e($c['telephone']); ?></td>
            <td><span class="badge bg-secondary"><?php echo (int) $c['nb_contrats']; ?></span></td>
            <td class="text-end">
              <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
                <a href="modifier.php?id=<?php echo $c['id_client']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
              <?php endif; ?>
              <?php if ($_SESSION['id_role'] == ROLE_ADMIN): ?>
                <a href="supprimer.php?id=<?php echo $c['id_client']; ?>" class="btn btn-sm btn-outline-danger"
                   data-confirm="Supprimer le client <?php echo e($c['nom_client']); ?> ?"><i class="bi bi-trash"></i></a>
              <?php endif; ?>
            </td>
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
