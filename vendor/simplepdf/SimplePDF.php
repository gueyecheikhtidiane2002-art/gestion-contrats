<?php
/**
 * vendor/simplepdf/SimplePDF.php
 * ------------------------------------------------------------
 * Générateur PDF minimaliste en PHP pur, sans aucune dépendance
 * externe ni Composer, écrit directement au format PDF 1.4.
 *
 * Il couvre le besoin du cahier des charges : "Export PDF d'au
 * moins un état officiel". Pour un projet plus riche (plusieurs
 * pages, images, tableaux complexes), il est recommandé de le
 * remplacer par TCPDF, FPDF ou DOMPDF (voir README.md du projet
 * pour les instructions d'installation via Composer).
 *
 * Utilisation :
 *   $pdf = new SimplePDF();
 *   $pdf->addPage();
 *   $pdf->setFontSize(16);
 *   $pdf->text(20, 20, "Titre du document");
 *   $pdf->line(20, 25, 190, 25);
 *   $pdf->output('mon_fichier.pdf');   // téléchargement direct
 * ------------------------------------------------------------
 */

class SimplePDF
{
    private $pageWidth = 210;   // A4 en mm
    private $pageHeight = 297;
    private $content = "";
    private $fontSize = 11;
    private $pages = [];

    public function addPage()
    {
        if ($this->content !== "") {
            $this->pages[] = $this->content;
        }
        $this->content = "";
        $this->fontSize = 11;
    }

    public function setFontSize($size)
    {
        $this->fontSize = $size;
    }

    /** Convertit des mm en points PDF (1 mm = 2.83465 pt) */
    private function mm($v)
    {
        return $v * 2.83465;
    }

    /**
     * Écrit du texte. Coordonnées (x,y) en mm depuis le coin HAUT-GAUCHE
     * de la page (convention intuitive), converties en interne vers le
     * repère PDF natif (origine en bas à gauche).
     */
    public function text($x, $y, $texte, $gras = false)
    {
        $xPt = $this->mm($x);
        $yPt = $this->mm($this->pageHeight - $y);
        $texte = $this->echapper($texte);
        $font = $gras ? "/F2" : "/F1";
        $this->content .= "BT $font " . $this->fontSize . " Tf $xPt $yPt Td ($texte) Tj ET\n";
    }

    /** Trace une ligne horizontale/verticale simple (coordonnées en mm) */
    public function line($x1, $y1, $x2, $y2)
    {
        $x1p = $this->mm($x1); $y1p = $this->mm($this->pageHeight - $y1);
        $x2p = $this->mm($x2); $y2p = $this->mm($this->pageHeight - $y2);
        $this->content .= "0.5 w $x1p $y1p m $x2p $y2p l S\n";
    }

    /** Rectangle rempli (pour bandeaux de titre par exemple) - couleur RGB 0-1 */
    public function rectRempli($x, $y, $largeur, $hauteur, $r, $g, $b)
    {
        $xp = $this->mm($x); $yp = $this->mm($this->pageHeight - $y - $hauteur);
        $lp = $this->mm($largeur); $hp = $this->mm($hauteur);
        $this->content .= "$r $g $b rg $xp $yp $lp $hp re f\n";
    }

    private function echapper($texte)
    {
        // Conversion en Latin-1 (WinAnsiEncoding) + échappement des caractères PDF réservés
        $texte = @iconv('UTF-8', 'CP1252//TRANSLIT', $texte);
        if ($texte === false) $texte = $texte;
        $texte = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $texte);
        return $texte;
    }

    /** Génère le binaire PDF final et le renvoie sous forme de chaîne */
    public function genererBinaire()
    {
        if ($this->content !== "") {
            $this->pages[] = $this->content;
        }
        $objets = [];

        // 1: Catalog, 2: Pages, 3: Font Helvetica, 4: Font Helvetica-Bold
        $objets[1] = "<< /Type /Catalog /Pages 2 0 R >>";

        $idsPages = [];
        $offsetObjet = 5; // les pages/contenus commencent à l'objet 5
        $contenuObjets = [];
        foreach ($this->pages as $i => $flux) {
            $idPage = $offsetObjet++;
            $idContenu = $offsetObjet++;
            $idsPages[] = $idPage;
            $objets[$idPage] = "<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> "
                . "/MediaBox [0 0 " . round($this->mm($this->pageWidth)) . " " . round($this->mm($this->pageHeight)) . "] "
                . "/Contents $idContenu 0 R >>";
            $contenuObjets[$idContenu] = $flux;
        }
        foreach ($contenuObjets as $id => $flux) {
            $objets[$id] = "<< /Length " . strlen($flux) . " >>\nstream\n$flux" . "endstream";
        }

        $kids = implode(' ', array_map(fn($id) => "$id 0 R", $idsPages));
        $objets[2] = "<< /Type /Pages /Kids [$kids] /Count " . count($idsPages) . " >>";
        $objets[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objets[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        ksort($objets);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objets as $num => $corps) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "$num 0 obj\n$corps\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $totalObjets = max(array_keys($objets)) + 1;
        $pdf .= "xref\n0 $totalObjets\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjets; $i++) {
            $off = $offsets[$i] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size $totalObjets /Root 1 0 R >>\nstartxref\n$xrefStart\n%%EOF";

        return $pdf;
    }

    /** Envoie le PDF au navigateur (téléchargement / affichage inline) */
    public function output($nomFichier = 'document.pdf')
    {
        $binaire = $this->genererBinaire();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nomFichier . '"');
        header('Content-Length: ' . strlen($binaire));
        echo $binaire;
    }
}
