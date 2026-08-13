<?php
$pageActuelle = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
  <div class="brand">
    <i class="bi bi-file-earmark-text"></i> Gestion Contrats
    <div class="role-badge"><?php echo e(libelleRole($_SESSION['id_role'])); ?></div>
  </div>

  <a href="<?php echo BASE_URL; ?>dashboard.php" class="<?php echo $pageActuelle === 'dashboard.php' ? 'active' : ''; ?>">
    <i class="bi bi-speedometer2"></i> Tableau de bord
  </a>

  <a href="<?php echo BASE_URL; ?>modules/contrats/liste.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/contrats/') !== false ? 'active' : ''; ?>">
    <i class="bi bi-file-earmark-ruled"></i> Contrats
  </a>

  <a href="<?php echo BASE_URL; ?>modules/risques/liste.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/risques/') !== false ? 'active' : ''; ?>">
    <i class="bi bi-exclamation-triangle"></i> Analyse des risques
  </a>

  <a href="<?php echo BASE_URL; ?>modules/clients/liste.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/clients/') !== false ? 'active' : ''; ?>">
    <i class="bi bi-people"></i> Clients
  </a>

  <?php if ($_SESSION['id_role'] == ROLE_ADMIN): ?>
  <a href="<?php echo BASE_URL; ?>modules/utilisateurs/liste.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/utilisateurs/') !== false ? 'active' : ''; ?>">
    <i class="bi bi-person-badge"></i> Utilisateurs
  </a>
  <a href="<?php echo BASE_URL; ?>modules/audit/liste.php" class="<?php echo strpos($_SERVER['REQUEST_URI'], '/audit/') !== false ? 'active' : ''; ?>">
    <i class="bi bi-journal-check"></i> Journal d'audit
  </a>
  <?php endif; ?>
</div>
