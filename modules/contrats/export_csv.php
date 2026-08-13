<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';

$database = new Database();
$pdo = $database->getConnection();

// Réutilisation des mêmes filtres que la liste (recherche + statut + risque + type)
$recherche   = nettoyer($_GET['recherche'] ?? '');
$filtreStatut = nettoyer($_GET['statut'] ?? '');
$filtreRisque = nettoyer($_GET['risque'] ?? '');
$filtreType   = nettoyer($_GET['type'] ?? '');

$conditions = [];
$parametres = [];
if ($recherche !== '') {
    $conditions[] = "(c.reference LIKE :recherche OR c.titre LIKE :recherche2 OR cl.nom_client LIKE :recherche3)";
    $parametres[':recherche'] = "%$recherche%"; $parametres[':recherche2'] = "%$recherche%"; $parametres[':recherche3'] = "%$recherche%";
}
if ($filtreStatut !== '') { $conditions[] = "c.statut = :statut"; $parametres[':statut'] = $filtreStatut; }
if ($filtreRisque !== '') { $conditions[] = "c.niveau_risque_global = :risque"; $parametres[':risque'] = $filtreRisque; }
if ($filtreType !== '') { $conditions[] = "c.id_type = :type"; $parametres[':type'] = $filtreType; }
$whereSql = count($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

$sql = "SELECT c.reference, c.titre, cl.nom_client, tc.libelle AS type_libelle,
               c.date_debut, c.date_fin, c.montant, c.devise, c.statut, c.niveau_risque_global
        FROM contrats c
        JOIN clients cl ON cl.id_client = c.id_client
        JOIN types_contrats tc ON tc.id_type = c.id_type
        $whereSql
        ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($parametres);
$contrats = $stmt->fetchAll();

journaliser($pdo, 'EXPORT_CSV', 'contrats', null, 'Export CSV de la liste des contrats (' . count($contrats) . ' lignes)');

// ---- Génération du fichier CSV ----
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="contrats_' . date('Ymd_His') . '.csv"');

$sortie = fopen('php://output', 'w');
fputs($sortie, "\xEF\xBB\xBF"); // BOM UTF-8 pour un affichage correct sous Excel

fputcsv($sortie, ['Reference', 'Titre', 'Client', 'Type', 'Date debut', 'Date fin', 'Montant', 'Devise', 'Statut', 'Niveau de risque'], ';');

foreach ($contrats as $c) {
    fputcsv($sortie, [
        $c['reference'],
        $c['titre'],
        $c['nom_client'],
        $c['type_libelle'],
        date('d/m/Y', strtotime($c['date_debut'])),
        date('d/m/Y', strtotime($c['date_fin'])),
        $c['montant'],
        $c['devise'],
        str_replace('_', ' ', $c['statut']),
        $c['niveau_risque_global'],
    ], ';');
}
fclose($sortie);
exit;
