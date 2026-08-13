<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN]);

$database = new Database();
$pdo = $database->getConnection();

$recherche = nettoyer($_GET['recherche'] ?? '');
$filtreRole = nettoyer($_GET['role'] ?? '');

$conditions = [];
$parametres = [];
if ($recherche !== '') {
    $conditions[] = "(u.nom LIKE :r OR u.prenom LIKE :r2 OR u.email LIKE :r3)";
    $parametres[':r'] = "%$recherche%"; $parametres[':r2'] = "%$recherche%"; $parametres[':r3'] = "%$recherche%";
}
if ($filtreRole !== '') {
    $conditions[] = "u.id_role = :role";
    $parametres[':role'] = $filtreRole;
}
$whereSql = count($conditions) ? "WHERE " . implode(' AND ', $conditions) : "";

$total = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs u $whereSql");
$total->execute($parametres);
$total = $total->fetchColumn();
$pagination = paginer($total);

$stmt = $pdo->prepare("SELECT u.*, r.nom_role FROM utilisateurs u JOIN roles r ON r.id_role = u.id_role
                        $whereSql ORDER BY u.nom ASC LIMIT :limite OFFSET :offset");
foreach ($parametres as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limite', $pagination['parPage'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$utilisateurs = $stmt->fetchAll();

$roles = $pdo->query("SELECT * FROM roles ORDER BY id_role")->fetchAll();

$titrePage = "Utilisateurs";
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Utilisateurs (<?php echo $total; ?>)</h5>
  <a href="ajouter.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg"></i> Nouvel utilisateur</a>
</div>

<?php if (isset($_GET['succes'])): ?>
  <div class="alert alert-success alert-auto-dismiss">Opération effectuée avec succès.</div>
<?php endif; ?>

<div class="card p-3 mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-6">
      <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Nom, prénom ou email..." value="<?php echo e($recherche); ?>">
    </div>
    <div class="col-md-3">
      <select name="role" class="form-select form-select-sm">
        <option value="">Tous les rôles</option>
        <?php foreach ($roles as $r): ?>
          <option value="<?php echo $r['id_role']; ?>" <?php echo ($filtreRole==$r['id_role'])?'selected':''; ?>><?php echo e($r['nom_role']); ?></option>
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
      <thead><tr><th>Nom complet</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (empty($utilisateurs)): ?><tr><td colspan="6" class="text-center text-muted py-4">Aucun utilisateur trouvé.</td></tr><?php endif; ?>
        <?php foreach ($utilisateurs as $u): ?>
          <tr>
            <td><strong><?php echo e($u['prenom'].' '.$u['nom']); ?></strong></td>
            <td><?php echo e($u['email']); ?></td>
            <td><span class="badge bg-secondary"><?php echo e($u['nom_role']); ?></span></td>
            <td><?php echo $u['statut']==='Actif' ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-dark">Inactif</span>'; ?></td>
            <td class="small"><?php echo $u['derniere_connexion'] ? date('d/m/Y H:i', strtotime($u['derniere_connexion'])) : '—'; ?></td>
            <td class="text-end">
              <a href="modifier.php?id=<?php echo $u['id_utilisateur']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
              <?php if ($u['id_utilisateur'] != $_SESSION['id_utilisateur']): ?>
                <a href="supprimer.php?id=<?php echo $u['id_utilisateur']; ?>" class="btn btn-sm btn-outline-danger"
                   data-confirm="Supprimer l'utilisateur <?php echo e($u['prenom'].' '.$u['nom']); ?> ?"><i class="bi bi-trash"></i></a>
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
