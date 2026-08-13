<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($titrePage) ? e($titrePage) . ' - ' : ''; ?>Gestion des Contrats</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<!-- Style du projet -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body>
<div class="d-flex">
<?php include __DIR__ . '/sidebar.php'; ?>

<div class="flex-grow-1">
  <div class="topbar d-flex justify-content-between align-items-center">
    <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="document.querySelector('.sidebar').classList.toggle('show')">
      <i class="bi bi-list"></i>
    </button>
    <h5 class="mb-0"><?php echo isset($titrePage) ? e($titrePage) : ''; ?></h5>
    <div class="d-flex align-items-center gap-3">
      <span class="text-muted small d-none d-sm-inline">
        <i class="bi bi-person-circle"></i>
        <?php echo e($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?>
        (<?php echo e(libelleRole($_SESSION['id_role'])); ?>)
      </span>
      <a href="<?php echo BASE_URL; ?>logout.php" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-box-arrow-right"></i> Déconnexion
      </a>
    </div>
  </div>
  <div class="main-content">
