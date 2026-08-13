<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();

$id_contrat = (int) ($_GET['id_contrat'] ?? $_POST['id_contrat'] ?? 0);
$stmtContrat = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id");
$stmtContrat->execute([':id' => $id_contrat]);
$contrat = $stmtContrat->fetch();
if (!$contrat) { header("Location: ../contrats/liste.php"); exit; }

$erreurs = [];
$d = ['categorie_risque'=>'Operationnel','description'=>'','probabilite'=>'3','impact'=>'3','mesures_mitigation'=>'','date_evaluation'=>date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) $d[$k] = nettoyer($_POST[$k] ?? $v);

    $categoriesValides = ['Financier','Juridique','Operationnel','Conformite','Reputation','Autre'];
    if (!in_array($d['categorie_risque'], $categoriesValides, true)) $erreurs[] = "Catégorie invalide.";
    if ($d['description'] === '') $erreurs[] = "La description du risque est obligatoire.";
    if (!ctype_digit($d['probabilite']) || $d['probabilite'] < 1 || $d['probabilite'] > 5) $erreurs[] = "La probabilité doit être comprise entre 1 et 5.";
    if (!ctype_digit($d['impact']) || $d['impact'] < 1 || $d['impact'] > 5) $erreurs[] = "L'impact doit être compris entre 1 et 5.";
    if ($d['date_evaluation'] === '') $erreurs[] = "La date d'évaluation est obligatoire.";

    if (empty($erreurs)) {
        $stmt = $pdo->prepare("INSERT INTO risques (id_contrat, categorie_risque, description, probabilite, impact, mesures_mitigation, id_evaluateur, date_evaluation)
                                VALUES (:id_contrat, :cat, :description, :proba, :impact, :mesures, :evaluateur, :date)");
        $stmt->execute([
            ':id_contrat' => $id_contrat, ':cat' => $d['categorie_risque'], ':description' => $d['description'],
            ':proba' => $d['probabilite'], ':impact' => $d['impact'], ':mesures' => $d['mesures_mitigation'],
            ':evaluateur' => $_SESSION['id_utilisateur'], ':date' => $d['date_evaluation'],
        ]);
        $idNouveau = $pdo->lastInsertId();
        $score = (int) $d['probabilite'] * (int) $d['impact'];

        journaliser($pdo, 'CREATION_RISQUE', 'risques', $idNouveau, "Ajout d'un risque (score $score/25) sur le contrat " . $contrat['reference']);

        // ---------------- Envoi d'email automatique si risque élevé/critique (score >= 15) ----------------
        if ($score >= 15) {
            $admins = $pdo->query("SELECT email, prenom, nom FROM utilisateurs WHERE id_role = " . ROLE_ADMIN . " AND statut='Actif'")->fetchAll();
            $sujet = "[ALERTE RISQUE] Contrat " . $contrat['reference'] . " - Score $score/25";
            $messageHtml = "<p>Un risque de niveau élevé a été identifié sur le contrat <strong>" . e($contrat['reference']) . "</strong> (" . e($contrat['titre']) . ").</p>"
                . "<p><strong>Catégorie :</strong> " . e($d['categorie_risque']) . "<br>"
                . "<strong>Description :</strong> " . e($d['description']) . "<br>"
                . "<strong>Score de risque :</strong> $score / 25</p>"
                . "<p>Merci de consulter la plateforme pour plus de détails.</p>";

            foreach ($admins as $admin) {
                $envoye = envoyerEmail($admin['email'], $sujet, $messageHtml);
                $notif = $pdo->prepare("INSERT INTO notifications (id_contrat, type_notification, destinataire, sujet, statut_envoi)
                                         VALUES (:id_contrat, 'RISQUE_ELEVE', :dest, :sujet, :statut)");
                $notif->execute([
                    ':id_contrat' => $id_contrat, ':dest' => $admin['email'], ':sujet' => $sujet,
                    ':statut' => $envoye ? 'Envoye' : 'Echec',
                ]);
            }
            journaliser($pdo, 'ENVOI_EMAIL_ALERTE', 'risques', $idNouveau, "Alerte email envoyée pour risque critique sur " . $contrat['reference']);
        }

        header("Location: ../contrats/voir.php?id=$id_contrat&succes=modification");
        exit;
    }
}

$titrePage = "Nouveau risque";
include __DIR__ . '/../../includes/header.php';
?>
<div class="card p-4">
  <h5 class="mb-1">Ajouter un risque</h5>
  <p class="text-muted small mb-4">Contrat concerné : <strong><?php echo e($contrat['reference']); ?></strong> — <?php echo e($contrat['titre']); ?></p>

  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $err) echo '<li>'.e($err).'</li>'; ?></ul></div>
  <?php endif; ?>

  <form method="POST" class="row g-3 needs-validation" novalidate>
    <input type="hidden" name="id_contrat" value="<?php echo $id_contrat; ?>">

    <div class="col-md-4">
      <label class="form-label">Catégorie de risque *</label>
      <select name="categorie_risque" class="form-select" required>
        <?php foreach (['Financier','Juridique','Operationnel','Conformite','Reputation','Autre'] as $c): ?>
          <option value="<?php echo $c; ?>" <?php echo $d['categorie_risque']===$c?'selected':''; ?>><?php echo $c; ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Probabilité (1 à 5) *</label>
      <input type="number" name="probabilite" min="1" max="5" class="form-control" required value="<?php echo e($d['probabilite']); ?>">
      <div class="invalid-feedback">Valeur entre 1 et 5 requise.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Impact (1 à 5) *</label>
      <input type="number" name="impact" min="1" max="5" class="form-control" required value="<?php echo e($d['impact']); ?>">
      <div class="invalid-feedback">Valeur entre 1 et 5 requise.</div>
    </div>

    <div class="col-12">
      <label class="form-label">Description du risque *</label>
      <textarea name="description" class="form-control" rows="3" required><?php echo e($d['description']); ?></textarea>
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>

    <div class="col-12">
      <label class="form-label">Mesures de mitigation</label>
      <textarea name="mesures_mitigation" class="form-control" rows="2"><?php echo e($d['mesures_mitigation']); ?></textarea>
    </div>

    <div class="col-md-4">
      <label class="form-label">Date d'évaluation *</label>
      <input type="date" name="date_evaluation" class="form-control" required value="<?php echo e($d['date_evaluation']); ?>">
    </div>

    <div class="col-12">
      <div class="alert alert-info small mb-0">
        <i class="bi bi-info-circle"></i> Un score ≥ 15/25 (probabilité × impact) déclenche automatiquement un email d'alerte aux administrateurs.
      </div>
    </div>

    <div class="col-12 d-flex gap-2 mt-2">
      <button class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer le risque</button>
      <a href="../contrats/voir.php?id=<?php echo $id_contrat; ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
