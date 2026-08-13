<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

// ---------------- Recherche & filtres multi-critères ----------------
$recherche   = nettoyer($_GET['recherche'] ?? '');
$filtreStatut = nettoyer($_GET['statut'] ?? '');
$filtreRisque = nettoyer($_GET['risque'] ?? '');
$filtreType   = nettoyer($_GET['type'] ?? '');

$conditions = [];
$parametres = [];

if ($recherche !== '') {
    $conditions[] = "(c.reference LIKE :recherche OR c.titre LIKE :recherche2 OR cl.nom_client LIKE :recherche3)";
    $parametres[':recherche']  = "%$recherche%";
    $parametres[':recherche2'] = "%$recherche%";
    $parametres[':recherche3'] = "%$recherche%";
}
if ($filtreStatut !== '') {
    $conditions[] = "c.statut = :statut";
    $parametres[':statut'] = $filtreStatut;
}
if ($filtreRisque !== '') {
    $conditions[] = "c.niveau_risque_global = :risque";
    $parametres[':risque'] = $filtreRisque;
}
if ($filtreType !== '') {
    $conditions[] = "c.id_type = :type";
    $parametres[':type'] = $filtreType;
}

$whereSql = count($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// ---------------- Comptage total pour la pagination ----------------
$sqlCount = "SELECT COUNT(*) FROM contrats c
             JOIN clients cl ON cl.id_client = c.id_client
             $whereSql";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($parametres);
$total = $stmtCount->fetchColumn();

$pagination = paginer($total);

// ---------------- Récupération des contrats de la page courante ----------------
$sql = "SELECT c.*, cl.nom_client, tc.libelle AS type_libelle,
               u.nom AS resp_nom, u.prenom AS resp_prenom
        FROM contrats c
        JOIN clients cl ON cl.id_client = c.id_client
        JOIN types_contrats tc ON tc.id_type = c.id_type
        JOIN utilisateurs u ON u.id_utilisateur = c.id_responsable
        $whereSql
        ORDER BY c.created_at DESC
        LIMIT :limite OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($parametres as $cle => $valeur) {
    $stmt->bindValue($cle, $valeur);
}
$stmt->bindValue(':limite', $pagination['parPage'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();
$contrats = $stmt->fetchAll();

$types = $pdo->query("SELECT * FROM types_contrats ORDER BY libelle")->fetchAll();

$titrePage = "Contrats";
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Liste des contrats (<?php echo $total; ?>)</h5>
  <div class="d-flex gap-2">
    <a href="export_csv.php?<?php echo http_build_query($_GET); ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
    </a>
    <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
    <a href="ajouter.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg"></i> Nouveau contrat</a>
    <?php endif; ?>
  </div>
</div>

<!-- Formulaire de recherche et filtres multi-critères -->
<div class="card p-3 mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-4">
      <input type="text" name="recherche" class="form-control form-control-sm" placeholder="Référence, titre ou client..." value="<?php echo e($recherche); ?>">
    </div>
    <div class="col-md-2">
      <select name="statut" class="form-select form-select-sm">
        <option value="">Tous statuts</option>
        <?php foreach (['Brouillon','Actif','En_attente','Expire','Resilie','Cloture'] as $s): ?>
          <option value="<?php echo $s; ?>" <?php echo $filtreStatut === $s ? 'selected' : ''; ?>><?php echo str_replace('_',' ',$s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="risque" class="form-select form-select-sm">
        <option value="">Tous risques</option>
        <?php foreach (['Faible','Moyen','Eleve','Critique'] as $r): ?>
          <option value="<?php echo $r; ?>" <?php echo $filtreRisque === $r ? 'selected' : ''; ?>><?php echo $r; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="type" class="form-select form-select-sm">
        <option value="">Tous types</option>
        <?php foreach ($types as $t): ?>
          <option value="<?php echo $t['id_type']; ?>" <?php echo ($filtreType == $t['id_type']) ? 'selected' : ''; ?>><?php echo e($t['libelle']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-1">
      <button class="btn btn-sm btn-accent w-100" type="submit"><i class="bi bi-search"></i> Filtrer</button>
      <a href="liste.php" class="btn btn-sm btn-outline-secondary" title="Réinitialiser"><i class="bi bi-x-lg"></i></a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead>
        <tr>
          <th>Référence</th>
          <th>Titre</th>
          <th>Client</th>
          <th>Type</th>
          <th>Échéance</th>
          <th>Montant</th>
          <th>Statut</th>
          <th>Risque</th>
          <th>Responsable</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($contrats)): ?>
          <tr><td colspan="10" class="text-center text-muted py-4">Aucun contrat trouvé.</td></tr>
        <?php endif; ?>
        <?php foreach ($contrats as $c): ?>
          <tr>
            <td><strong><?php echo e($c['reference']); ?></strong></td>
            <td><?php echo e($c['titre']); ?></td>
            <td><?php echo e($c['nom_client']); ?></td>
            <td><?php echo e($c['type_libelle']); ?></td>
            <td><?php echo date('d/m/Y', strtotime($c['date_fin'])); ?></td>
            <td><?php echo number_format($c['montant'], 0, ',', ' '); ?> <?php echo e($c['devise']); ?></td>
            <td><?php echo badgeStatut($c['statut']); ?></td>
            <td><?php echo badgeRisque($c['niveau_risque_global']); ?></td>
            <td class="small"><?php echo e($c['resp_prenom'] . ' ' . $c['resp_nom']); ?></td>
            <td class="text-end">
              <a href="voir.php?id=<?php echo $c['id_contrat']; ?>" class="btn btn-sm btn-outline-primary" title="Voir"><i class="bi bi-eye"></i></a>
              <?php if (in_array($_SESSION['id_role'], [ROLE_ADMIN, ROLE_AVANCE])): ?>
              <a href="modifier.php?id=<?php echo $c['id_contrat']; ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
              <?php endif; ?>
              <?php if ($_SESSION['id_role'] == ROLE_ADMIN): ?>
              <a href="supprimer.php?id=<?php echo $c['id_contrat']; ?>" class="btn btn-sm btn-outline-danger" title="Supprimer"
                 data-confirm="Confirmez-vous la suppression du contrat <?php echo e($c['reference']); ?> ? Cette action est irréversible.">
                <i class="bi bi-trash"></i>
              </a>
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
