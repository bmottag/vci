<?php

namespace App\Libraries;

use TCPDF;

class PdfBuilder
{
    public function create($title = '')
    {
        $pdf = new TCPDF();

        $pdf->SetCreator('VCI');
        $pdf->SetAuthor('VCI');
        $pdf->SetTitle($title);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $pdf->SetMargins(10, 25, 10);
        $pdf->SetAutoPageBreak(true, 10);

        $pdf->SetFont('dejavusans', '', 8);

        // Página inicial
        $pdf->AddPage();

        // Logo automático
        $logo = FCPATH . 'images/logo.png';

        if (is_file($logo)) {
            $pdf->Image($logo, 10, 8, 30);
        }

        return $pdf;
    }

    /**
     * @param array $margins [left, top, right, bottom] en mm; vacio = margenes por defecto de TCPDF
     */
    public function createWithHeader(string $title, string $subtitle = '', string $orientation = 'P', array $margins = []): VciPDF
    {
        [$left, $top, $right, $bottom] = $margins ?: [PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT, PDF_MARGIN_BOTTOM];

        $pdf = new VciPDF($orientation);
        $pdf->setVciHeaderInfo($title, $subtitle);

        $pdf->SetCreator('VCI');
        $pdf->SetAuthor('VCI');
        $pdf->SetTitle($title);

        $pdf->setPrintFooter(false);
        $pdf->SetMargins($left, $top, $right);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetAutoPageBreak(true, $bottom);
        $pdf->SetFont('dejavusans', '', 8);

        $pdf->AddPage();

        return $pdf;
    }
}

class VciPDF extends TCPDF
{
    private string $vciTitle    = '';
    private string $vciSubtitle = '';
    public string $vciFooter    = ''; // texto del pie de pagina (ver Footer())

    public function setVciHeaderInfo(string $title, string $subtitle): void
    {
        $this->vciTitle    = $title;
        $this->vciSubtitle = $subtitle;
    }

    public function Header(): void
    {
        $logo = FCPATH . 'images/logo.png';
        if (is_file($logo)) {
            $this->Image($logo, $this->original_lMargin, $this->header_margin, 30);
        }

        $this->SetFont('dejavusans', 'B', 11);
        $this->SetTextColor(0, 64, 255);
        $this->SetXY($this->original_lMargin + 35, $this->header_margin + 2);
        $this->Cell(0, 6, $this->vciTitle, 0, 2, 'L');

        $this->SetFont('dejavusans', '', 8);
        $this->SetTextColor(0, 64, 128);
        foreach (explode("\n", $this->vciSubtitle) as $line) {
            $this->SetX($this->original_lMargin + 35);
            $this->Cell(0, 4, $line, 0, 2, 'L');
        }

        $this->SetTextColor(0, 0, 0);
    }

    /**
     * Pie de pagina: texto a la izquierda y "Page x of y" a la derecha.
     * Solo se dibuja si se activa con setPrintFooter(true)
     */
    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetDrawColor(200, 200, 200);
        $this->Line($this->original_lMargin, $this->GetY(), $this->getPageWidth() - $this->original_rMargin, $this->GetY());
        $this->SetFont('dejavusans', '', 6.5);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 5, $this->vciFooter, 0, 0, 'L');
        $this->Cell(0, 5, $this->getAliasRightShift() . 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }
}
