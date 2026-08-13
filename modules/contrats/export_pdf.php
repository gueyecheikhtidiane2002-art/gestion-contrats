<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../vendor/simplepdf/SimplePDF.php';

$database = new Database();
$pdo = $database->getConnection();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT c.*, cl.nom_client, cl.email AS client_email, cl.adresse AS client_adresse,
                               tc.libelle AS type_libelle, u.nom AS resp_nom, u.prenom AS resp_prenom
                        FROM contrats c
                        JOIN clients cl ON cl.id_client = c.id_client
                        JOIN types_contrats tc ON tc.id_type = c.id_type
                        JOIN utilisateurs u ON u.id_utilisateur = c.id_responsable
                        WHERE c.id_contrat = :id");
$stmt->execute([':id' => $id]);
$contrat = $stmt->fetch();

if (!$contrat) {
    header("Location: liste.php");
    exit;
}

$stmtRisques = $pdo->prepare("SELECT * FROM risques WHERE id_contrat = :id ORDER BY score_risque DESC");
$stmtRisques->execute([':id' => $id]);
$risques = $stmtRisques->fetchAll();

journaliser($pdo, 'EXPORT_PDF', 'contrats', $id, "Export PDF de la fiche contrat " . $contrat['reference']);

$pdf = new SimplePDF();
$pdf->addPage();

// Bandeau de titre
$pdf->rectRempli(0, 0, 210, 28, 0.10, 0.17, 0.30);
$pdf->setFontSize(16);
$pdf->text(20, 15, "FICHE CONTRAT - " . $contrat['reference'], true);
$pdf->setFontSize(10);
$pdf->text(20, 23, "Plateforme de Gestion des Contrats - Genere le " . date('d/m/Y a H:i'));

$y = 40;
$pdf->setFontSize(13);
$pdf->text(20, $y, "Informations generales", true);
$y += 8;
$pdf->setFontSize(10.5);

$lignes = [
    "Titre du contrat : " . $contrat['titre'],
    "Client : " . $contrat['nom_client'],
    "Type de contrat : " . $contrat['type_libelle'],
    "Responsable : " . $contrat['resp_prenom'] . ' ' . $contrat['resp_nom'],
    "Date de debut : " . date('d/m/Y', strtotime($contrat['date_debut'])),
    "Date de fin : " . date('d/m/Y', strtotime($contrat['date_fin'])),
    "Montant : " . number_format($contrat['montant'], 0, ',', ' ') . ' ' . $contrat['devise'],
    "Statut : " . str_replace('_', ' ', $contrat['statut']),
    "Niveau de risque global : " . $contrat['niveau_risque_global'],
];
foreach ($lignes as $ligne) {
    $pdf->text(20, $y, $ligne);
    $y += 7;
}

if (!empty($contrat['description'])) {
    $y += 3;
    $pdf->setFontSize(13);
    $pdf->text(20, $y, "Description", true);
    $y += 8;
    $pdf->setFontSize(10.5);
    foreach (explode("\n", wordwrap($contrat['description'], 95, "\n")) as $ligneDesc) {
        $pdf->text(20, $y, $ligneDesc);
        $y += 6;
    }
}

$y += 5;
$pdf->line(20, $y, 190, $y);
$y += 10;

$pdf->setFontSize(13);
$pdf->text(20, $y, "Analyse des risques associes (" . count($risques) . ")", true);
$y += 8;
$pdf->setFontSize(9.5);

if (empty($risques)) {
    $pdf->text(20, $y, "Aucun risque evalue pour ce contrat.");
    $y += 7;
} else {
    $pdf->text(20, $y, "Categorie", true);
    $pdf->text(60, $y, "Description", true);
    $pdf->text(140, $y, "Probabilite", true);
    $pdf->text(165, $y, "Impact", true);
    $pdf->text(180, $y, "Score", true);
    $y += 6;
    foreach ($risques as $r) {
        $pdf->text(20, $y, $r['categorie_risque']);
        $pdf->text(60, $y, mb_substr($r['description'], 0, 45));
        $pdf->text(142, $y, $r['probabilite'] . '/5');
        $pdf->text(167, $y, $r['impact'] . '/5');
        $pdf->text(182, $y, $r['score_risque'] . '/25');
        $y += 6;
    }
}

$pdf->setFontSize(8);
$pdf->text(20, 285, "Document genere automatiquement - Projet n.64 Master 2 CCA - ESP Dakar");

$pdf->output("Contrat_" . $contrat['reference'] . ".pdf");
exit;
