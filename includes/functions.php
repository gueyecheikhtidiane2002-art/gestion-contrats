<?php
/**
 * includes/functions.php
 * ------------------------------------------------------------
 * Fonctions utilitaires réutilisées dans tout le projet.
 * ------------------------------------------------------------
 */

/**
 * Échappe une chaîne pour un affichage HTML sûr (protection XSS).
 * À utiliser systématiquement autour de toute donnée affichée.
 */
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Nettoie une entrée texte simple (trim + suppression balises).
 * La protection réelle contre l'injection SQL vient des requêtes préparées PDO,
 * pas de cette fonction : elle sert uniquement à assainir l'affichage / le stockage.
 */
function nettoyer($valeur)
{
    return trim(strip_tags($valeur ?? ''));
}

/**
 * Enregistre une action dans le journal d'audit (audit trail horodaté).
 * À appeler après chaque action sensible : connexion, création, modification, suppression...
 */
function journaliser(PDO $pdo, $action, $entite = null, $id_entite = null, $details = null)
{
    $id_utilisateur = $_SESSION['id_utilisateur'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';

    $sql = "INSERT INTO journal_audit (id_utilisateur, action, entite_concernee, id_entite, details, adresse_ip)
            VALUES (:id_utilisateur, :action, :entite, :id_entite, :details, :ip)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id_utilisateur' => $id_utilisateur,
        ':action'         => $action,
        ':entite'         => $entite,
        ':id_entite'      => $id_entite,
        ':details'        => $details,
        ':ip'             => $ip,
    ]);
}

/**
 * Calcule les informations de pagination.
 * Retourne un tableau : page courante, offset SQL, nombre total de pages.
 */
function paginer($totalElements, $parPage = ELEMENTS_PAR_PAGE)
{
    $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
    $totalPages = max(1, (int) ceil($totalElements / $parPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $parPage;

    return [
        'page'        => $page,
        'parPage'     => $parPage,
        'offset'      => $offset,
        'totalPages'  => $totalPages,
        'totalElements' => $totalElements,
    ];
}

/**
 * Génère les liens HTML de pagination (à réutiliser sur toutes les listes).
 */
function afficherPagination($pagination, $urlBase)
{
    if ($pagination['totalPages'] <= 1) return;

    $separateur = (strpos($urlBase, '?') === false) ? '?' : '&';
    echo '<nav aria-label="Pagination"><ul class="pagination justify-content-center">';

    for ($i = 1; $i <= $pagination['totalPages']; $i++) {
        $actif = ($i == $pagination['page']) ? 'active' : '';
        echo '<li class="page-item ' . $actif . '">
                <a class="page-link" href="' . $urlBase . $separateur . 'page=' . $i . '">' . $i . '</a>
              </li>';
    }
    echo '</ul></nav>';
}

/**
 * Retourne le libellé lisible d'un rôle à partir de son id.
 */
function libelleRole($id_role)
{
    $roles = [
        ROLE_ADMIN    => 'Administrateur',
        ROLE_AVANCE   => 'Utilisateur avancé',
        ROLE_STANDARD => 'Utilisateur standard',
    ];
    return $roles[$id_role] ?? 'Inconnu';
}

/**
 * Retourne une classe Bootstrap "badge" selon le niveau de risque.
 */
function badgeRisque($niveau)
{
    $classes = [
        'Faible'  => 'bg-success',
        'Moyen'   => 'bg-warning text-dark',
        'Eleve'   => 'bg-orange text-white',
        'Critique'=> 'bg-danger',
    ];
    $classe = $classes[$niveau] ?? 'bg-secondary';
    return '<span class="badge ' . $classe . '">' . e($niveau) . '</span>';
}

/**
 * Retourne une classe Bootstrap "badge" selon le statut du contrat.
 */
function badgeStatut($statut)
{
    $classes = [
        'Brouillon'  => 'bg-secondary',
        'Actif'      => 'bg-success',
        'En_attente' => 'bg-warning text-dark',
        'Expire'     => 'bg-danger',
        'Resilie'    => 'bg-dark',
        'Cloture'    => 'bg-info text-dark',
    ];
    $classe = $classes[$statut] ?? 'bg-secondary';
    $libelle = str_replace('_', ' ', $statut);
    return '<span class="badge ' . $classe . '">' . e($libelle) . '</span>';
}

/**
 * Envoi d'un email simple via la fonction mail() native de PHP.
 * NB : sous XAMPP (Windows), il faut configurer sendmail.ini / php.ini avec un
 * compte SMTP (ex: Gmail) pour que mail() fonctionne réellement en local.
 * Voir le README.md du projet pour la configuration détaillée,
 * ou remplacer cette fonction par PHPMailer (voir instructions README).
 */
function envoyerEmail($destinataire, $sujet, $messageHtml)
{
    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Gestion Contrats <no-reply@gestioncontrats.sn>" . "\r\n";

    return @mail($destinataire, $sujet, $messageHtml, $headers);
}

/**
 * Génère automatiquement une référence de contrat unique du type CTR-ANNEE-XXX
 */
function genererReference(PDO $pdo)
{
    $annee = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contrats WHERE reference LIKE :prefix");
    $stmt->execute([':prefix' => "CTR-$annee-%"]);
    $compteur = $stmt->fetchColumn() + 1;
    return sprintf("CTR-%s-%03d", $annee, $compteur);
}
