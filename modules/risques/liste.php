<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

$recherche = nettoyer($_GET['recherche'] ?? '');
$filtreCategorie = nettoyer($_GET['categorie'] ?? '');

$conditions = [];
$parametres = [];
if ($recherche !== '') {
    $conditions[] = "(r.description LIKE :r OR c.reference LIKE :r2 OR c.titre LIKE :r3)";
    $parametres[':r'] = "%$recherche%"; $parametres[':r2'] = "%$recherche%"; $parametres[':r3'] = "%$recherche%";
}
if ($filtreCategorie !== '') {
    $conditions[] = "r.categorie_risque = :cat";
    $parametres[':cat'] = $filtreCategorie;
}
$whereSql = count($conditions) ? "WHERE " . implode(' AND ', $conditions) : "";

$total = $pdo->prepare("SELECT COUNT(*) FROM risques r JOIN contrats c ON c.id_contrat = r.id_contrat $whereSql");
$total->execute($parametres);
$total = $total->fetchColumn();
$pagination = paginer($total);

$sql = "SELECT r.*, c.reference, c.titre AS contrat_titre
        FROM risques r
        JOIN contrats c ON c.id_contrat = r.id_contrat
        $whereSql
        ORDER BY r.score_risque DESC
        LIMIT :limite OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($parametres as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limite', $pagination['parPage'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$risques = $stmt->fetchAll();

$titrePage = "Analyse des risques";
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Registre des risques (<?php echo $total; ?>)</h5>
</div>

<div class="card p-3 mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-6">
      <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Description, référence ou titre du contrat..." value="<?php echo e($recherche); ?>">
    </div>
    <div class="col-md-3">
      <select name="categorie" class="form-select form-select-sm">
        <option value="">Toutes catégories</option>
        <?php foreach (['Financier','Juridique','Operationnel','Conformite','Reputation','Autre'] as $c): ?>
          <option value="<?php echo $c; ?>" <?php echo $filtreCategorie===$c?'selected':''; ?>><?php echo $c; ?></option>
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
      <thead><tr><th>Contrat</th><th>Catégorie</th><th>Description</th><th>Proba.</th><th>Impact</th><th>Score</th><th>Niveau</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if (empty($risques)): ?><tr><td colspan="8" class="text-center text-muted py-4">Aucun risque trouvé.</td></tr><?php endif; ?>
        <?php foreach ($risques as $r):
          $niveau = $r['score_risque'] >= 20 ? 'Critique' : ($r['score_risque'] >= 12 ? 'Eleve' : ($r['score_risque'] >= 6 ? 'Moyen' : 'Faible'));
        ?>
          <tr>
            <td><a href="../contrats/voir.php?id=<?php echo $r['id_contrat']; ?>"><?php echo e($r['reference']); ?></a></td>
            <td><?php echo e($r['categorie_risque']); ?></td>
            <td class="small"><?php echo e(mb_strimwidth($r['description'], 0, 60, '...')); ?></td>
            <td><?php echo (int) $r['probabilite']; ?>/5</td>
            <td><?php echo (int) $r['impact']; ?>/5</td>
            <td><strong><?php echo (int) $r['score_risque']; ?>/25</strong></td>
            <td><?php echo badgeRisque($niveau); ?></td>
            <td class="text-end">
              <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
                <a href="modifier.php?id=<?php echo $r['id_risque']; ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
              <?php endif; ?>
              <?php if ($_SESSION['id_role'] == ROLE_ADMIN): ?>
                <a href="supprimer.php?id=<?php echo $r['id_risque']; ?>" class="btn btn-sm btn-outline-danger"
                   data-confirm="Supprimer ce risque ?"><i class="bi bi-trash"></i></a>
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
