<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
verifierRole([ROLE_ADMIN, ROLE_AVANCE]);

$database = new Database();
$pdo = $database->getConnection();

$erreurs = [];
$donnees = [
    'titre' => '', 'description' => '', 'id_client' => '', 'id_type' => '',
    'id_responsable' => '', 'date_debut' => '', 'date_fin' => '',
    'montant' => '', 'devise' => 'FCFA', 'statut' => 'Brouillon', 'niveau_risque_global' => 'Faible'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($donnees as $champ => $valeurDefaut) {
        $donnees[$champ] = nettoyer($_POST[$champ] ?? $valeurDefaut);
    }

    // ---------------- Validation côté serveur (obligatoire, ne jamais se fier au JS seul) ----------------
    if ($donnees['titre'] === '') $erreurs[] = "Le titre est obligatoire.";
    if ($donnees['id_client'] === '' || !ctype_digit($donnees['id_client'])) $erreurs[] = "Le client est obligatoire.";
    if ($donnees['id_type'] === '' || !ctype_digit($donnees['id_type'])) $erreurs[] = "Le type de contrat est obligatoire.";
    if ($donnees['id_responsable'] === '' || !ctype_digit($donnees['id_responsable'])) $erreurs[] = "Le responsable est obligatoire.";
    if ($donnees['date_debut'] === '' || $donnees['date_fin'] === '') {
        $erreurs[] = "Les dates de début et de fin sont obligatoires.";
    } elseif ($donnees['date_fin'] <= $donnees['date_debut']) {
        $erreurs[] = "La date de fin doit être postérieure à la date de début.";
    }
    if (!is_numeric($donnees['montant']) || (float) $donnees['montant'] <= 0) {
        $erreurs[] = "Le montant doit être un nombre positif.";
    }
    $statutsValides = ['Brouillon','Actif','En_attente','Expire','Resilie','Cloture'];
    if (!in_array($donnees['statut'], $statutsValides, true)) $erreurs[] = "Statut invalide.";
    $risquesValides = ['Faible','Moyen','Eleve','Critique'];
    if (!in_array($donnees['niveau_risque_global'], $risquesValides, true)) $erreurs[] = "Niveau de risque invalide.";

    if (empty($erreurs)) {
        $reference = genererReference($pdo);

        $sql = "INSERT INTO contrats
                (reference, titre, description, id_client, id_type, id_responsable, date_debut, date_fin, montant, devise, statut, niveau_risque_global)
                VALUES (:reference, :titre, :description, :id_client, :id_type, :id_responsable, :date_debut, :date_fin, :montant, :devise, :statut, :niveau_risque)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':reference'      => $reference,
            ':titre'          => $donnees['titre'],
            ':description'    => $donnees['description'],
            ':id_client'      => $donnees['id_client'],
            ':id_type'        => $donnees['id_type'],
            ':id_responsable' => $donnees['id_responsable'],
            ':date_debut'     => $donnees['date_debut'],
            ':date_fin'       => $donnees['date_fin'],
            ':montant'        => $donnees['montant'],
            ':devise'         => $donnees['devise'] ?: 'FCFA',
            ':statut'         => $donnees['statut'],
            ':niveau_risque'  => $donnees['niveau_risque_global'],
        ]);

        $idNouveauContrat = $pdo->lastInsertId();
        journaliser($pdo, 'CREATION_CONTRAT', 'contrats', $idNouveauContrat, "Création du contrat $reference");

        header("Location: voir.php?id=$idNouveauContrat&succes=creation");
        exit;
    }
}

$clients = $pdo->query("SELECT * FROM clients ORDER BY nom_client")->fetchAll();
$types = $pdo->query("SELECT * FROM types_contrats ORDER BY libelle")->fetchAll();
$utilisateurs = $pdo->query("SELECT * FROM utilisateurs WHERE statut = 'Actif' ORDER BY nom")->fetchAll();

$titrePage = "Nouveau contrat";
include __DIR__ . '/../../includes/header.php';
?>

<div class="card p-4">
  <h5 class="mb-4">Créer un nouveau contrat</h5>

  <?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($erreurs as $err) echo '<li>' . e($err) . '</li>'; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" class="row g-3 needs-validation" novalidate>
    <div class="col-md-8">
      <label class="form-label">Titre du contrat *</label>
      <input type="text" name="titre" class="form-control" required value="<?php echo e($donnees['titre']); ?>">
      <div class="invalid-feedback">Le titre est obligatoire.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Montant *</label>
      <div class="input-group">
        <input type="number" step="0.01" min="1" name="montant" class="form-control" required value="<?php echo e($donnees['montant']); ?>">
        <select name="devise" class="form-select" style="max-width:100px;">
          <option <?php echo $donnees['devise']==='FCFA'?'selected':''; ?>>FCFA</option>
          <option <?php echo $donnees['devise']==='EUR'?'selected':''; ?>>EUR</option>
          <option <?php echo $donnees['devise']==='USD'?'selected':''; ?>>USD</option>
        </select>
      </div>
      <div class="invalid-feedback">Montant positif requis.</div>
    </div>

    <div class="col-12">
      <label class="form-label">Description</label>
      <textarea name="description" class="form-control" rows="3"><?php echo e($donnees['description']); ?></textarea>
    </div>

    <div class="col-md-4">
      <label class="form-label">Client *</label>
      <select name="id_client" class="form-select" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach ($clients as $cl): ?>
          <option value="<?php echo $cl['id_client']; ?>" <?php echo ($donnees['id_client']==$cl['id_client'])?'selected':''; ?>><?php echo e($cl['nom_client']); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Type de contrat *</label>
      <select name="id_type" class="form-select" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach ($types as $t): ?>
          <option value="<?php echo $t['id_type']; ?>" <?php echo ($donnees['id_type']==$t['id_type'])?'selected':''; ?>><?php echo e($t['libelle']); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Responsable *</label>
      <select name="id_responsable" class="form-select" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach ($utilisateurs as $u): ?>
          <option value="<?php echo $u['id_utilisateur']; ?>" <?php echo ($donnees['id_responsable']==$u['id_utilisateur'])?'selected':''; ?>><?php echo e($u['prenom'].' '.$u['nom']); ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>

    <div class="col-md-3">
      <label class="form-label">Date de début *</label>
      <input type="date" name="date_debut" class="form-control" required value="<?php echo e($donnees['date_debut']); ?>">
      <div class="invalid-feedback">Champ obligatoire.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">Date de fin *</label>
      <input type="date" name="date_fin" class="form-control" required value="<?php echo e($donnees['date_fin']); ?>">
      <div class="invalid-feedback">Doit être postérieure à la date de début.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label">Statut</label>
      <select name="statut" class="form-select">
        <?php foreach (['Brouillon','Actif','En_attente','Expire','Resilie','Cloture'] as $s): ?>
          <option value="<?php echo $s; ?>" <?php echo $donnees['statut']===$s?'selected':''; ?>><?php echo str_replace('_',' ',$s); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label">Niveau de risque global</label>
      <select name="niveau_risque_global" class="form-select">
        <?php foreach (['Faible','Moyen','Eleve','Critique'] as $r): ?>
          <option value="<?php echo $r; ?>" <?php echo $donnees['niveau_risque_global']===$r?'selected':''; ?>><?php echo $r; ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-12 d-flex gap-2 mt-4">
      <button type="submit" class="btn btn-accent"><i class="bi bi-check-lg"></i> Enregistrer le contrat</button>
      <a href="liste.php" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
