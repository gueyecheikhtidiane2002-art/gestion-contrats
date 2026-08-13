<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

// ---- Indicateurs clés (KPI) ----
$totalContrats = $pdo->query("SELECT COUNT(*) FROM contrats")->fetchColumn();
$contratsActifs = $pdo->query("SELECT COUNT(*) FROM contrats WHERE statut = 'Actif'")->fetchColumn();
$montantTotal = $pdo->query("SELECT COALESCE(SUM(montant),0) FROM contrats WHERE statut = 'Actif'")->fetchColumn();
$risquesCritiques = $pdo->query("SELECT COUNT(*) FROM contrats WHERE niveau_risque_global IN ('Eleve','Critique')")->fetchColumn();

// Contrats arrivant à échéance dans les 60 prochains jours
$stmtExpiration = $pdo->prepare("SELECT reference, titre, date_fin,
        (SELECT nom_client FROM clients c WHERE c.id_client = contrats.id_client) AS client
    FROM contrats
    WHERE date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
      AND statut = 'Actif'
    ORDER BY date_fin ASC LIMIT 5");
$stmtExpiration->execute();
$contratsAExpirer = $stmtExpiration->fetchAll();

// ---- Données pour graphique 1 : répartition des contrats par statut ----
$parStatut = $pdo->query("SELECT statut, COUNT(*) AS total FROM contrats GROUP BY statut")->fetchAll();

// ---- Données pour graphique 2 : répartition par niveau de risque global ----
$parRisque = $pdo->query("SELECT niveau_risque_global, COUNT(*) AS total FROM contrats GROUP BY niveau_risque_global")->fetchAll();

// ---- Données pour graphique 3 : montant total des contrats par type ----
$parType = $pdo->query("SELECT tc.libelle, COALESCE(SUM(c.montant),0) AS total
                         FROM types_contrats tc
                         LEFT JOIN contrats c ON c.id_type = tc.id_type
                         GROUP BY tc.id_type, tc.libelle")->fetchAll();

$titrePage = "Tableau de bord";
include __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card-stat bg-primary-custom">
      <span>Contrats totaux</span>
      <h3><?php echo (int) $totalContrats; ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-stat bg-accent">
      <span>Contrats actifs</span>
      <h3><?php echo (int) $contratsActifs; ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-stat bg-warning-custom">
      <span>Montant actif (FCFA)</span>
      <h3><?php echo number_format((float) $montantTotal, 0, ',', ' '); ?></h3>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card-stat bg-danger-custom">
      <span>Risques élevés / critiques</span>
      <h3><?php echo (int) $risquesCritiques; ?></h3>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card p-3">
      <h6 class="mb-3">Répartition des contrats par statut</h6>
      <canvas id="graphStatut" height="220"></canvas>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card p-3">
      <h6 class="mb-3">Répartition par niveau de risque global</h6>
      <canvas id="graphRisque" height="220"></canvas>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-7">
    <div class="card p-3">
      <h6 class="mb-3">Montant total des contrats par type</h6>
      <canvas id="graphType" height="220"></canvas>
    </div>
  </div>
  <div class="col-md-5">
    <div class="card p-3">
      <h6 class="mb-3"><i class="bi bi-alarm text-danger"></i> Échéances proches (60 jours)</h6>
      <?php if (empty($contratsAExpirer)): ?>
        <p class="text-muted small">Aucun contrat actif n'arrive à échéance prochainement.</p>
      <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($contratsAExpirer as $c): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <strong><?php echo e($c['reference']); ?></strong><br>
                <span class="small text-muted"><?php echo e($c['titre']); ?> — <?php echo e($c['client']); ?></span>
              </div>
              <span class="badge bg-danger"><?php echo date('d/m/Y', strtotime($c['date_fin'])); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
const dataStatut = <?php echo json_encode($parStatut); ?>;
const dataRisque = <?php echo json_encode($parRisque); ?>;
const dataType = <?php echo json_encode($parType); ?>;

new Chart(document.getElementById('graphStatut'), {
  type: 'doughnut',
  data: {
    labels: dataStatut.map(d => d.statut.replace('_',' ')),
    datasets: [{
      data: dataStatut.map(d => d.total),
      backgroundColor: ['#6b7280','#16a34a','#d97706','#dc2626','#1f2937','#0d9488']
    }]
  },
  options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('graphRisque'), {
  type: 'bar',
  data: {
    labels: dataRisque.map(d => d.niveau_risque_global),
    datasets: [{
      label: 'Nombre de contrats',
      data: dataRisque.map(d => d.total),
      backgroundColor: ['#16a34a','#d97706','#ea580c','#dc2626']
    }]
  },
  options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});

new Chart(document.getElementById('graphType'), {
  type: 'bar',
  data: {
    labels: dataType.map(d => d.libelle),
    datasets: [{
      label: 'Montant total (FCFA)',
      data: dataType.map(d => d.total),
      backgroundColor: '#1a2b4c'
    }]
  },
  options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
