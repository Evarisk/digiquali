<?php
/* Copyright (C) 2025-2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 * or see https://www.gnu.org/
 */

/**
 * \file    core/modules/digiqualidocuments/controldocument/pdf_controldocument.modules.php
 * \ingroup digiquali
 * \brief   File of class to generate control document pdf
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/modules/project/modules_project.php';
require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';
require_once DOL_DOCUMENT_ROOT . '/projet/class/task.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/stock/class/productlot.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';

// Load Saturne libraries
dol_include_once('/saturne/core/modules/saturne/modules_saturne.php');
dol_include_once('/saturne/class/saturnesignature.class.php');

// Load DigiQuali libraries
require_once __DIR__ . '/../../../../../../digiquali/class/sheet.class.php';
require_once __DIR__ . '/../../../../../../digiquali/class/question.class.php';
require_once __DIR__ . '/../../../../../../digiquali/class/questiongroup.class.php';
require_once __DIR__ . '/../../../../../../digiquali/class/answer.class.php';
require_once __DIR__ . '/../../../../../../digiquali/class/control.class.php';
require_once __DIR__ . '/../../../../../../digiquali/lib/digiquali_answer.lib.php';

/**
 * Class to build control document pdf
 */
class pdf_controldocument extends SaturneDocumentModel
{
    /**
     * @var DoliDB Database handler
     */
    public $db;

    /**
     * @var string model name
     */
    public $name;

    /**
     * @var string model description (short text)
     */
    public $description;

    /**
     * @var string Module
     */
    public string $module = 'digiquali';

    /**
     * @var string Document type
     */
    public string $document_type = 'controldocument';

    // Color palette
    private array $colorNavy  = [26, 45, 64];
    private array $colorTeal  = [0, 157, 170];
    private array $colorGray  = [108, 117, 125];
    private array $colorLight = [245, 247, 250];
    private array $colorWhite = [255, 255, 255];
    private array $colorBlack = [40, 40, 40];

    // Answer pictogram → display config (fa = UTF-8 encoded FontAwesome 5 solid glyph)
    private array $answerConfig = [
        'check'        => ['abbrev' => 'C',   'rgb' => [56, 161, 105],  'fa' => "\xef\x80\x8c"], // fa-check      U+F00C
        'times'        => ['abbrev' => 'NC',  'rgb' => [220, 53, 69],   'fa' => "\xef\x80\x8d"], // fa-times      U+F00D
        'tools'        => ['abbrev' => 'TO',  'rgb' => [255, 152, 0],   'fa' => "\xef\x9f\x99"], // fa-tools      U+F7D9
        'N/A'          => ['abbrev' => 'N/A', 'rgb' => [108, 117, 125], 'fa' => null],
        'eye'          => ['abbrev' => 'Commentaire', 'rgb' => [26, 41, 128],   'fa' => "\xef\x81\xae"], // fa-eye        U+F06E
        'level-up-alt' => ['abbrev' => 'PP',  'rgb' => [255, 152, 0],   'fa' => "\xef\x8e\xbf"], // fa-level-up-alt U+F3BF
        'star'         => ['abbrev' => 'PF',  'rgb' => [103, 58, 183],  'fa' => "\xef\x80\x85"], // fa-star       U+F005
    ];

    private string $faFontName = '';

    private string $generatedFilename = '';

    /**
     * @var Translate Output langs of the document being written, set by prepareDocument() for the page footer
     */
    private Translate $documentLangs;

    /**
     * @var string Translation key of the model name, written in the page footer
     */
    protected string $modelLabelKey = 'ControlDocumentPDF';

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs;

        parent::__construct($db, $this->module, $this->document_type);

        $this->name        = $langs->trans('ControlDocumentPDF');
        $this->description = $langs->trans('ControlDocumentPDFDescription');
        $this->type        = 'pdf';
        $this->height      = 10;
    }

    /**
     * Kept for interface compatibility — not called by write_file.
     */
    protected function _pagehead(&$pdf, $object, $sheet, $project, $outputLangs, $defaultFontSize)
    {
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    private function getAnswerConfig(?string $pictogram): array
    {
        return $this->answerConfig[$pictogram] ?? ['abbrev' => '?', 'rgb' => [128, 128, 128]];
    }

    private function isChoiceType(string $type): bool
    {
        return in_array($type, ['UniqueChoice', 'OkKo', 'OkKoToFixNonApplicable', 'MarqueNF', 'Iso9001', 'MultipleChoices']);
    }

    private function getAbbrevConfig(string $abbrev): array
    {
        $map = [
            'C'   => [56, 161, 105],
            'NC'  => [220, 53, 69],
            'Commentaire' => [26, 41, 128],
            'PP'  => [255, 152, 0],
            'PF'  => [103, 58, 183],
            'N/A' => [108, 117, 125],
        ];
        return $map[$abbrev] ?? [128, 128, 128];
    }

    private function cleanText(?string $text): string
    {
        return html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Label and color of the object status badge (draft / validated / locked).
     */
    private function getStatusBadge($control, $outputLangs): array
    {
        if ($control->status >= 2) {
            return ['label' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('Locked')), 'color' => [26, 45, 64]];
        }
        if ($control->status == 1) {
            return ['label' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('Validated')), 'color' => [40, 167, 69]];
        }
        if ($control->status == 0) {
            return ['label' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('Draft')), 'color' => $this->colorGray];
        }
        return ['label' => '', 'color' => $this->colorGray];
    }

    private function fillRect($pdf, float $x, float $y, float $w, float $h, array $rgb): void
    {
        $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->Rect($x, $y, $w, $h, 'F');
    }

    /**
     * Whether TCPDF can draw this file: it exists and its size can be read. A vanished photo gives the path of a
     * thumb that was never made (".../thumbs/-1"), and an unreadable one only feeds TCPDF warnings
     *
     * @param  string $path Image path
     * @return bool         True if the image can be drawn
     */
    private function isDrawableImage(string $path): bool
    {
        if (!is_file($path)) {
            return false;
        }
        $info = @getimagesize($path);

        return is_array($info) && $info[0] > 0 && $info[1] > 0;
    }

    private function drawSectionTitle($pdf, string $text): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $y       = $pdf->GetY();
        $barH    = 8;
        $this->fillRect($pdf, $this->marge_gauche, $y, 3, $barH, $this->colorTeal);
        $this->fillRect($pdf, $this->marge_gauche + 3, $y, $usableW - 3, $barH, [232, 246, 248]);
        $pdf->SetFont('', 'B', 9);
        $pdf->SetTextColor(...$this->colorNavy);
        $pdf->SetXY($this->marge_gauche + 7, $y + ($barH - 5) / 2);
        $pdf->Cell(0, 5, $text, 0, 1, 'L');
        $pdf->Ln(3);
    }

    private function drawAnswerCircle($pdf, float $cx, float $cy, float $r, string $abbrev, array $rgb, ?string $faChar = null): void
    {
        $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->SetDrawColor($rgb[0], $rgb[1], $rgb[2]);
        $pdf->Circle($cx, $cy, $r, 0, 360, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $useFa = !empty($faChar) && !empty($this->faFontName);

        // Save current font so we can restore it after the icon
        $prevFamily = $pdf->getFontFamily();
        $prevStyle  = $pdf->getFontStyle();
        $prevSize   = $pdf->getFontSizePt();

        if ($useFa) {
            // Material Design recommends min 16sp for small icons → ≥8pt in PDF, scale ≈ 75% of circle diameter
            $fontSize = max(8, min(12, (int)($r * 2.0)));
            $pdf->SetFont($this->faFontName, '', $fontSize);
        } else {
            $baseSize = max(6, min(9, (int)($r * 1.5)));
            $len      = mb_strlen($abbrev);
            $fontSize = $len >= 4 ? max(5, $baseSize - 2) : ($len === 3 ? max(5, $baseSize - 1) : $baseSize);
            $pdf->SetFont('', 'B', $fontSize);
        }
        $char  = $useFa ? $faChar : $abbrev;
        $textH = $fontSize * 0.35;
        $pdf->SetXY($cx - $r, $cy - $textH - 0.5);
        $pdf->Cell($r * 2, $textH * 2 + 1, $char, 0, 0, 'C');

        // Restore previous font
        if (!empty($prevFamily)) {
            $pdf->SetFont($prevFamily, $prevStyle, $prevSize);
        }

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(128, 128, 128);
    }

    // ─── Per-page decorations ──────────────────────────────────────────────────

    private function drawTopRight($pdf): void
    {
    }

    private function drawPageFooter($pdf): void
    {
        global $mysoc;

        $outputLangs = $this->documentLangs;
        $pageW       = $pdf->getPageWidth();
        $usableW     = $pageW - $this->marge_gauche - $this->marge_droite;
        $footerY     = $pdf->getPageHeight() - $this->marge_basse - 4;

        $parts = [];
        if (!empty($mysoc->name)) {
            $parts[] = $mysoc->name;
        }
        if (!empty($mysoc->address)) {
            $parts[] = $mysoc->address;
        }
        if (!empty($mysoc->url)) {
            $parts[] = $mysoc->url;
        }
        if (!empty($mysoc->phone)) {
            $parts[] = $mysoc->phone;
        }
        $footerLeft = implode(' · ', $parts);

        $pageLabel = $outputLangs->transnoentities('Page') . ' ' . $pdf->PageNo() . ' / ' . $pdf->getAliasNbPages();

        $pdf->SetAutoPageBreak(false, 0);
        $pdf->SetTextColor(160, 160, 160);
        $pdf->SetFont('', '', 7);

        // Row 1: generated filename (left) · model name (right)
        if (!empty($this->generatedFilename)) {
            // $this->name is translated in the language of the user, not of the document
            $modelLabel = $outputLangs->transnoentities('PDFControlTemplate', $outputLangs->transnoentities($this->modelLabelKey));
            $pdf->SetXY($this->marge_gauche, $footerY - 5);
            $pdf->Cell($usableW * 0.65, 4, $this->generatedFilename, 0, 0, 'L');
            $pdf->Cell($usableW * 0.35, 4, $modelLabel, 0, 0, 'R');
        }

        // Row 2: company info (left) · page number (right)
        $pdf->SetXY($this->marge_gauche, $footerY);
        $pdf->Cell($usableW * 0.75, 4, $footerLeft, 0, 0, 'L');
        $pdf->Cell($usableW * 0.25, 4, $pageLabel, 0, 0, 'R');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetAutoPageBreak(true, $this->marge_basse + 8);
    }

    // ─── Page break management ─────────────────────────────────────────────────

    public function checkPageBreak($pdf, $neededHeight): void
    {
        $pageHeight  = $pdf->getPageHeight();
        $breakMargin = $this->marge_basse + 8;
        $currentY    = $pdf->GetY();

        if ($currentY + (float)$neededHeight + $breakMargin > $pageHeight) {
            $this->drawPageFooter($pdf);
            $pdf->AddPage();
            $this->drawTopRight($pdf);
            $pdf->SetY($this->marge_haute);
        }
    }

    // ─── Drawing blocks ────────────────────────────────────────────────────────

    protected function drawTitleArea($pdf, $control, $sheet, $project, int $totalQ, $outputLangs): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;
        $y       = $this->marge_haute;

        // Company logo (fallback: DQ badge)
        global $conf, $mysoc;
        $badgeSz      = 14;
        $logoBlockW   = $badgeSz;
        $logoDisplayed = false;
        if (!empty($mysoc->logo)) {
            $logodir  = $conf->mycompany->dir_output;
            if (!empty($conf->multicompany->enabled)) {
                $logodir = $conf->mycompany->multidir_output[$conf->entity];
            }
            $logoPath = (!empty($mysoc->logo_small) && is_readable($logodir . '/logos/thumbs/' . $mysoc->logo_small))
                ? $logodir . '/logos/thumbs/' . $mysoc->logo_small
                : $logodir . '/logos/' . $mysoc->logo;
            if (is_readable($logoPath)) {
                $info = @getimagesize($logoPath);
                if ($info && $info[0] > 0 && $info[1] > 0) {
                    $logoBlockW = min(40, ($info[0] / $info[1]) * $badgeSz);
                }
                // The logo is fitted into the room kept for it beside the title: drawn at full height, a wide one ran under the title
                $pdf->Image($logoPath, $x, $y, $logoBlockW, $badgeSz, '', '', '', false, 300, '', false, false, 0, 'LM');
                $logoDisplayed = true;
            }
        }
        if (!$logoDisplayed) {
            $this->fillRect($pdf, $x, $y, $badgeSz, $badgeSz, $this->colorNavy);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('', 'B', 9);
            $pdf->SetXY($x, $y + 4);
            $pdf->Cell($badgeSz, 6, 'DQ', 0, 0, 'C');
        }

        // Status badge (top-right, on the title line) — kept out of the verdict box
        // so the object status is never read as the control result
        $statusBadge = $this->getStatusBadge($control, $outputLangs);
        $badgeW      = 0;
        if (!empty($statusBadge['label'])) {
            $pdf->SetFont('', 'B', 7);
            $badgeW = min(30, $pdf->GetStringWidth($statusBadge['label']) + 5);
            $badgeX = $x + $usableW - $badgeW;
            $this->fillRect($pdf, $badgeX, $y + 2, $badgeW, 5, $statusBadge['color']);
            $pdf->SetTextColor(...$this->colorWhite);
            $pdf->SetXY($badgeX, $y + 2);
            $pdf->Cell($badgeW, 5, $statusBadge['label'], 0, 0, 'C');
        }

        // Title — wraps beside the badge instead of running under it
        $titleX     = $x + $logoBlockW + 3;
        $titleW     = $x + $usableW - $titleX - ($badgeW > 0 ? $badgeW + 3 : 0);
        $titleLineH = 7;
        $title      = $control->ref . ' — ' . $sheet->label;
        $pdf->SetTextColor(...$this->colorNavy);
        $pdf->SetFont('', 'B', 13);
        $titleH = max(1, $pdf->getNumLines($title, $titleW)) * $titleLineH;
        $pdf->MultiCell($titleW, $titleLineH, $title, 0, 'L', false, 1, $titleX, $y + 1, true, 0, false, true, $titleH, 'T', false);

        // Subtitle — wraps under the title on the whole width rather than being cut
        $subtitleParts = [];
        if (!empty($sheet->description)) {
            // Line breaks of the description would leave the parts after it starting a line with a lone separator
            $subtitleParts[] = trim(preg_replace('/\s+/u', ' ', $this->cleanText($sheet->description)));
        }
        $subtitleParts[] = $outputLangs->transnoentities('PDFControlSheetRef', $sheet->ref);
        if (!empty($project->ref)) {
            $subtitleParts[] = $outputLangs->transnoentities('Project') . ' ' . $project->ref;
        }
        $subtitleParts[] = $totalQ . ' ' . $outputLangs->transnoentities('Questions');
        $subtitle = implode(' · ', $subtitleParts);

        $subtitleW     = $x + $usableW - $titleX;
        $subtitleLineH = 4;
        $subtitleY     = $y + 1 + $titleH + 1;
        $pdf->SetTextColor(...$this->colorGray);
        $pdf->SetFont('', '', 8);
        $subtitleH = max(1, $pdf->getNumLines($subtitle, $subtitleW)) * $subtitleLineH;
        $pdf->MultiCell($subtitleW, $subtitleLineH, $subtitle, 0, 'L', false, 1, $titleX, $subtitleY, true, 0, false, true, $subtitleH, 'T', false);

        $lineY = max($y + $badgeSz, $subtitleY + $subtitleH) + 3;

        // Teal separator line
        $pdf->SetDrawColor(...$this->colorTeal);
        $pdf->SetLineWidth(0.6);
        $pdf->Line($x, $lineY, $x + $usableW, $lineY);
        $pdf->SetLineWidth(0.2);
        $pdf->SetDrawColor(128, 128, 128);

        $pdf->SetY($lineY + 2);
        $pdf->SetTextColor(0, 0, 0);
    }

    protected function drawSectionBanner($pdf, string $text): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $y       = $pdf->GetY();
        $h       = 8;

        $this->fillRect($pdf, $this->marge_gauche, $y, $usableW, $h, $this->colorNavy);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('', 'B', 10);
        $pdf->SetXY($this->marge_gauche + 3, $y + 1.5);
        $pdf->Cell($usableW - 6, $h - 3, $text, 0, 0, 'L');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetY($y + $h);
    }

    /**
     * Rows and result of the summary of a control : its date, linked object, project, progress and auditors, then its verdict
     *
     * @param  Control      $control          Control
     * @param  Project      $project          Project of the control
     * @param  string       $linkedObjectText Object the control is linked to, see getLinkedObjectText()
     * @param  array        $signatures       Signatories of the control
     * @param  int          $totalQ           Number of questions
     * @param  int          $answeredQ        Number of questions answered
     * @param  Translate    $outputLangs      Output langs
     * @return array                          Rows and result box, as drawSynthesisSection() takes them
     */
    private function getControlSynthesis($control, $project, string $linkedObjectText, array $signatures, int $totalQ, int $answeredQ, $outputLangs): array
    {
        $auditorsText = $this->buildAuditorsText($signatures, $outputLangs);
        $projectText  = (!empty($project->ref) ? $project->ref . ' — ' : '') . $project->title;

        // Rows without value (no project, no linked object) are left out rather than shown empty
        $cellData = [
            [
                'label' => $outputLangs->transnoentities('ControlDate'),
                'value' => dol_print_date($control->control_date, 'dayhour', 'auto', $outputLangs),
                'teal'  => true,
            ],
        ];
        if ($linkedObjectText !== '') {
            $cellData[] = ['label' => $outputLangs->transnoentities('LinkedObject'), 'value' => $linkedObjectText, 'multiline' => true];
        }
        if ($projectText !== '') {
            $cellData[] = ['label' => $outputLangs->transnoentities('Project'), 'value' => $projectText, 'multiline' => true];
        }
        $cellData[] = ['label' => $outputLangs->transnoentities('Progress'), 'value' => $answeredQ . ' / ' . $totalQ . ' ' . $outputLangs->transnoentities('Questions')];
        $cellData[] = ['label' => $outputLangs->transnoentities('PDFControlAuditors'), 'value' => $auditorsText, 'multiline' => true];

        // Verdict (same labels as the control card: OK / KO / N/A translated)
        $verdictValue = (int) $control->verdict;
        // Not $control->fields['verdict']['arrayofkeyval']: it is already translated in the language of the user
        $result = [
            'label' => $outputLangs->transnoentities('PDFControlResult'),
            'value' => $outputLangs->transnoentities($verdictValue == 1 ? 'OK' : ($verdictValue == 2 ? 'KO' : 'N/A')),
            'color' => $verdictValue == 1 ? [40, 167, 69] : ($verdictValue == 2 ? [220, 53, 69] : $this->colorGray),
        ];

        return [$cellData, $result];
    }

    /**
     * Draw the summary of the document : the photo of the object, its rows of information, its result box and its public note
     *
     * @param  TCPDF        $pdf         PDF
     * @param  CommonObject $object      Object of the document (control or survey)
     * @param  array        $cellData    Rows of information : label and value, with the teal or multiline flags
     * @param  array        $result      Result box : label, value, color, and an optional detail line under the value
     * @param  Translate    $outputLangs Output langs
     * @return void
     */
    protected function drawSynthesisSection($pdf, $object, array $cellData, array $result, $outputLangs): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;
        $y       = $pdf->GetY() + 2;

        $photoW  = 32;
        $noteW   = 30;
        $rowH    = 7;
        $labelW  = 30;
        $infoX   = $x + $photoW + 3;
        $infoW   = $usableW - $photoW - $noteW - 6;

        $notePublicText = !empty($object->note_public) ? $this->cleanText($object->note_public) : '';

        // Multiline rows grow with their wrapped value
        $pdf->SetFont('', '', 8);
        $tableH = 0;
        foreach ($cellData as $index => $row) {
            if (!empty($row['multiline'])) {
                $cellData[$index]['height'] = max($rowH, (int)ceil($pdf->getStringHeight($infoW - $labelW - 2, $row['value'])) + 4);
            }
            $tableH += $cellData[$index]['height'] ?? $rowH;
        }

        // Photo block — try $object->photo first, then scan directory (ref and id variants)
        $objectPhoto = null;
        $multdir     = getMultidirOutput($object, $object->module);
        $photoDirs   = [
            $multdir . '/' . $object->element . '/' . $object->ref . '/photos',
            $multdir . '/' . $object->element . '/' . $object->id  . '/photos',
        ];

        foreach ($photoDirs as $photoDir) {
            if (!empty($object->photo) && is_file($photoDir . '/' . $object->photo)) {
                $thumb     = saturne_get_thumb_name($object->photo, 'medium', $photoDir);
                $candidate = $photoDir . '/thumbs/' . $thumb;
                if (is_string($thumb) && $this->isDrawableImage($candidate)) {
                    $objectPhoto = $candidate;
                    break;
                }
            }
            // Fallback: pick the first image of the directory that can be drawn
            if (is_dir($photoDir)) {
                $files = array_values(array_diff(scandir($photoDir), ['.', '..', 'thumbs']));
                foreach ($files as $photoFile) {
                    if (!in_array(strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        continue;
                    }
                    $fullPath = realpath($photoDir . '/' . $photoFile);
                    if ($fullPath && $this->isDrawableImage($fullPath)) {
                        $thumb       = saturne_get_thumb_name($photoFile, 'medium', $photoDir);
                        $candidate   = $photoDir . '/thumbs/' . $thumb;
                        $objectPhoto = is_string($thumb) && $this->isDrawableImage($candidate) ? $candidate : $fullPath;
                        break;
                    }
                }
            }
            if (!empty($objectPhoto)) {
                break;
            }
        }

        if (!empty($objectPhoto)) {
            $this->fillRect($pdf, $x, $y, $photoW, $tableH, [210, 215, 220]);
            $info = @getimagesize($objectPhoto);
            if ($info && $info[0] > 0 && $info[1] > 0) {
                $scale = min($photoW / $info[0], $tableH / $info[1]);
                $dW    = $info[0] * $scale;
                $dH    = $info[1] * $scale;
                $imgX  = $x + ($photoW - $dW) / 2;
                $imgY  = $y + ($tableH - $dH) / 2;
            } else {
                $dW = $photoW; $dH = $tableH; $imgX = $x; $imgY = $y;
            }
            $pdf->Image($objectPhoto, $imgX, $imgY, $dW, $dH);
        } else {
            $this->fillRect($pdf, $x, $y, $photoW, $tableH, [210, 215, 220]);
            if (!empty($this->faFontName)) {
                $iconSize   = max(10, min(16, (int)($photoW * 0.45)));
                $prevFamily = $pdf->getFontFamily();
                $prevStyle  = $pdf->getFontStyle();
                $prevSize   = $pdf->getFontSizePt();
                $pdf->SetFont($this->faFontName, '', $iconSize);
                $pdf->SetTextColor(160, 165, 170);
                $iconH = $iconSize * 0.35;
                $pdf->SetXY($x, $y + ($tableH / 2) - $iconH - 0.5);
                $pdf->Cell($photoW, $iconH * 2 + 1, "\xef\x80\xb0", 0, 0, 'C');
                if (!empty($prevFamily)) {
                    $pdf->SetFont($prevFamily, $prevStyle, $prevSize);
                }
                $pdf->SetTextColor(0, 0, 0);
            }
        }
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->Rect($x, $y, $photoW, $tableH);

        // NOTE box
        $noteX = $x + $usableW - $noteW;
        $pdf->SetDrawColor(...$this->colorTeal);
        $pdf->Rect($noteX, $y, $noteW, $tableH);

        // The box holds the result only — the object status badge lives in the page header
        $labelH   = 4;
        $valueH   = 9;
        $detailH  = !empty($result['detail']) ? $labelH * 2 : 0;
        $contentY = $y + max(2, ($tableH - ($labelH * 2 + $valueH + $detailH)) / 2);

        // Result label, wrapped on the 2 lines of the box
        $pdf->SetTextColor(...$this->colorNavy);
        $pdf->SetFont('', 'B', 7);
        $pdf->MultiCell($noteW - 2, $labelH, $result['label'], 0, 'C', false, 0, $noteX + 1, $contentY, true, 0, false, true, $labelH * 2, 'M', false);

        $pdf->SetTextColor(...$result['color']);
        $pdf->SetFont('', 'B', 14);
        $pdf->SetXY($noteX, $contentY + $labelH * 2);
        $pdf->Cell($noteW, $valueH, $result['value'], 0, 0, 'C');

        // A value alone may not tell whether it is good, e.g. the success rate of a survey
        if (!empty($result['detail'])) {
            $pdf->SetFont('', 'B', 8);
            $pdf->MultiCell($noteW - 2, $labelH, $result['detail'], 0, 'C', false, 0, $noteX + 1, $contentY + $labelH * 2 + $valueH, true, 0, false, true, $detailH, 'T', false);
        }

        $cellY = $y;
        foreach ($cellData as $row) {
            $curH = $row['height'] ?? $rowH;

            $this->fillRect($pdf, $infoX, $cellY, $labelW, $curH, $this->colorLight);
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->SetFont('', '', 7);
            $pdf->SetXY($infoX + 1, $cellY + 2);
            $pdf->Cell($labelW - 2, 3.5, $row['label'], 0, 0, 'L');

            $pdf->SetTextColor(...(!empty($row['teal']) ? $this->colorTeal : $this->colorBlack));
            $pdf->SetFont('', !empty($row['teal']) ? 'B' : '', 8);
            $pdf->SetXY($infoX + $labelW + 1, $cellY + 2);
            if (!empty($row['multiline'])) {
                $pdf->MultiCell($infoW - $labelW - 2, 3.5, $row['value'], 0, 'L');
            } else {
                $pdf->Cell($infoW - $labelW - 2, 3.5, $row['value'], 0, 0, 'L');
            }

            $pdf->SetDrawColor(210, 215, 220);
            $pdf->Rect($infoX, $cellY, $infoW, $curH);
            $pdf->SetDrawColor(128, 128, 128);
            $cellY += $curH;
        }

        // Note publique box (full-width, below main table)
        if (!empty($notePublicText)) {
            $boxY    = $y + $tableH + 2;
            $headerH = 5;
            $pdf->SetFont('', '', 8);
            $contentH = max(6, (int)ceil($pdf->getStringHeight($usableW - 4, $notePublicText)) + 2);
            $boxH    = $headerH + $contentH;

            $this->fillRect($pdf, $x, $boxY, $usableW, $headerH, $this->colorLight);
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->SetFont('', 'B', 7);
            $pdf->SetXY($x + 2, $boxY + 1);
            $pdf->Cell($usableW - 4, 3.5, $outputLangs->transnoentities('NotePublic'), 0, 0, 'L');

            $pdf->SetTextColor(...$this->colorBlack);
            $pdf->SetFont('', '', 8);
            $pdf->SetXY($x + 2, $boxY + $headerH + 1);
            $pdf->MultiCell($usableW - 4, 3.5, $notePublicText, 0, 'L');

            $pdf->SetDrawColor(210, 215, 220);
            $pdf->Rect($x, $boxY, $usableW, $boxH);
            $pdf->SetY($boxY + $boxH + 5);
        } else {
            $pdf->SetY($y + $tableH + 5);
        }
        $pdf->SetTextColor(0, 0, 0);
    }

    protected function buildAuditorsText(array $signatures, $outputLangs): string
    {
        if (empty($signatures)) {
            return '';
        }
        $parts     = [];
        $allSigned = true;
        foreach ($signatures as $sig) {
            $name = trim(($sig->firstname ?? '') . ' ' . ($sig->lastname ?? ''));
            if (!empty($sig->role)) {
                $name .= ' (' . $outputLangs->transnoentities($sig->role) . ')';
            }
            if (!empty($name)) {
                $parts[] = $name;
            }
            if (empty($sig->signature)) {
                $allSigned = false;
            }
        }
        if (empty($parts)) {
            return '';
        }
        // Only claim an electronic signature when every signatory actually signed
        return implode(' · ', $parts) . ($allSigned ? ' — ' . $outputLangs->transnoentities('PDFControlElectronicallySigned') : '');
    }

    /**
     * Type and name of the object the control is linked to, e.g. "Utilisateur — Crouzet Jean-Marc"
     *
     * @param  CommonObject $linkedObject   Linked object
     * @param  array        $objectMetadata Its entry in saturne_get_objects_metadata()
     * @param  Translate    $outputLangs    Output langs
     * @return string
     */
    protected function getLinkedObjectText($linkedObject, array $objectMetadata, $outputLangs): string
    {
        if (!empty($objectMetadata['langfile'])) {
            $outputLangs->load($objectMetadata['langfile']);
        }
        $typeLabel = $outputLangs->transnoentities(!empty($objectMetadata['langs']) ? $objectMetadata['langs'] : ucfirst($linkedObject->element));

        // name_field lists the properties that name the object ("lastname, firstname" for a user), the id-like ref is only a fallback
        $names = [];
        foreach (array_map('trim', explode(',', $objectMetadata['name_field'] ?? '')) as $field) {
            if ($field !== '' && !empty($linkedObject->$field)) {
                $names[] = $this->cleanText($linkedObject->$field);
            }
        }
        $name = !empty($names) ? implode(' ', $names) : (!empty($linkedObject->ref) ? $linkedObject->ref : $linkedObject->id);

        return $outputLangs->convToOutputCharset($typeLabel . ' — ' . $name);
    }

    private function drawGroupBanner($pdf, string $groupLabel, string $countText, array $stats): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;
        $lineH   = 4;

        // The counter keeps a column of its own on the right, the label wraps in what is left
        $pdf->SetFont('', '', 7.5);
        $countW = $pdf->GetStringWidth($countText) + 4;
        $labelW = $usableW - 6 - $countW;

        // Height follows the wrapped label so a long group name never overflows the banner
        $pdf->SetFont('', 'B', 8.5);
        $labelH = max(1, $pdf->getNumLines($groupLabel, $labelW)) * $lineH;
        $h      = max(7, $labelH + 3);

        $this->checkPageBreak($pdf, $h + 5);
        $y = $pdf->GetY();

        $this->fillRect($pdf, $x, $y, $usableW, $h, [232, 238, 245]);

        $pdf->SetTextColor(...$this->colorNavy);
        $pdf->SetFont('', 'B', 8.5);
        $pdf->MultiCell($labelW, $lineH, $groupLabel, 0, 'L', 0, 0, $x + 3, $y + 1.5, true, 0, false, true, $h - 3, 'T', false);

        $pdf->SetTextColor(...$this->colorGray);
        $pdf->SetFont('', '', 7.5);
        $pdf->SetXY($x + 3 + $labelW, $y + 1.5);
        $pdf->Cell($countW, $lineH, $countText, 0, 0, 'R');

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(128, 128, 128);
        $pdf->SetY($y + $h);
    }

    private function drawQuestionCard($pdf, $question, $controlLine, ?string $pictogram, ?string $answerColor, array $photos, $outputLangs, array $questionAnswers = []): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;

        $isChoice     = $this->isChoiceType($question->type);
        $isMultiple   = ($question->type === 'MultipleChoices');
        $isText       = ($question->type === 'Text');
        $isPercentage = ($question->type === 'Percentage');
        $isRange      = ($question->type === 'Range');
        $isDuration   = ($question->type === 'Duration');

        // ── Answer data ───────────────────────────────────────────────────────

        $answerText = '';
        if ($isText && !empty($controlLine) && $controlLine->answer !== null && $controlLine->answer !== '') {
            $answerText = $this->cleanText($controlLine->answer);
        }

        // MultipleChoices: build ordered list of selected answer display configs
        $selectedAnswers = [];
        if ($isMultiple && !empty($controlLine) && !empty($controlLine->answer) && $controlLine->answer !== '0') {
            $positions = array_map('trim', explode(',', (string)$controlLine->answer));
            foreach ($questionAnswers as $ans) {
                if (in_array((string)$ans->position, $positions, true)) {
                    $cfg              = $this->getAnswerConfig($ans->pictogram);
                    $rgb              = !empty($ans->color) ? $this->hexToRgb($ans->color) : $cfg['rgb'];
                    $selectedAnswers[] = ['abbrev' => $cfg['abbrev'], 'rgb' => $rgb, 'fa' => $cfg['fa'] ?? null];
                }
            }
        }
        $multiCount = count($selectedAnswers);

        // Percentage / Range / Duration: pre-format the value string
        $numericVal = '';
        if (($isPercentage || $isRange || $isDuration) && !empty($controlLine) && $controlLine->answer !== null && $controlLine->answer !== '') {
            if ($isDuration) {
                $numericVal = digiquali_format_duration($controlLine->answer);
            } else {
                $numericVal = $isPercentage
                    ? round((float)$controlLine->answer) . ' %'
                    : (string)$controlLine->answer;
            }
        }

        // ── Right column dimensions ───────────────────────────────────────────
        $circleD    = 9;
        $numericColW = 26;  // Percentage / Range value display
        $textColW    = 44;  // Text answer column

        if ($isChoice && !$isMultiple) {
            $rightW = $circleD + 12;                      // 23 mm — single circle + margins
        } elseif ($isMultiple) {
            $gap       = 2;
            $drawCount = max(1, $multiCount);
            $rightW    = $drawCount * $circleD + ($drawCount - 1) * $gap + 6;
        } elseif ($isPercentage || $isRange || $isDuration) {
            $rightW = $numericColW;                       // 26 mm — large numeric value
        } elseif ($isText && $answerText !== '') {
            $rightW = $textColW;                          // 44 mm — text answer column
        } else {
            $rightW = 0;
        }

        // Leave a 2 mm gap between text area and right column to avoid overlap
        $textAreaW  = $rightW > 0 ? ($usableW - $rightW - 8) : ($usableW - 6);
        $rightAreaX = $x + $usableW - $rightW;

        $obsText = !empty($controlLine) ? $this->cleanText($controlLine->comment ?? '') : '';
        $desc    = !empty($question->description) ? $this->cleanText($question->description) : '';

        // ── Height calculations ───────────────────────────────────────────────
        $pdf->SetFont('', '', 8);
        $titleH = $pdf->getNumLines($question->label, $textAreaW) * 4;
        $pdf->SetFont('', '', 7);
        $descH  = !empty($desc) ? $pdf->getNumLines($desc, $textAreaW) * 3.5 : 0;
        $obsLabelW = 23;
        $obsH      = !empty($obsText) ? $pdf->getNumLines($obsText, $textAreaW - $obsLabelW) * 3.5 : 0;

        $rightTextH = 0;
        if ($isText && $answerText !== '') {
            $rightTextH = $pdf->getNumLines($answerText, $textColW - 6) * 3.5;
        }

        $innerPad = 1.5;
        $leftH    = $innerPad + 5 + $titleH
            + ($descH > 0 ? $descH + 1 : 0)
            + ($obsH > 0 ? $obsH + 2 : 0)
            + $innerPad;

        $minH = $isChoice ? ($circleD + $innerPad * 2) : 15;
        if ($isText && $answerText !== '') {
            $minH = max($minH, $rightTextH + $innerPad * 2 + 5);
        }

        $cardH = max($leftH, $minH);

        $hasPhotos   = !empty($photos);
        $photoRowH   = $hasPhotos ? 20 : 0;
        $totalNeeded = $cardH + $photoRowH + 3;

        $this->checkPageBreak($pdf, $totalNeeded);
        $y = $pdf->GetY();

        // ── Card background ───────────────────────────────────────────────────
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetDrawColor(220, 224, 228);
        $pdf->Rect($x, $y, $usableW, $cardH, 'FD');

        // Left teal accent
        $this->fillRect($pdf, $x, $y, 2.5, $cardH, $this->colorTeal);


        // ── Right-side content ────────────────────────────────────────────────
        if ($isChoice && !$isMultiple) {
            // Single-choice: circle with FA icon
            $circleR  = $circleD / 2;
            $circleCX = $x + $usableW - $circleD - 3 + $circleR;
            $circleCY = $y + $cardH / 2;
            $cfg      = $this->getAnswerConfig($pictogram);
            $faChar   = $cfg['fa'] ?? null;
            $rgb      = !empty($answerColor) ? $this->hexToRgb($answerColor) : $cfg['rgb'];
            $this->drawAnswerCircle($pdf, $circleCX, $circleCY, $circleR, $cfg['abbrev'], $rgb, $faChar);

        } elseif ($isMultiple) {
            // Multiple-choice: one circle per selected answer, displayed horizontally
            $circleR  = $circleD / 2;
            $draws    = !empty($selectedAnswers) ? $selectedAnswers : [['abbrev' => '?', 'rgb' => $this->colorGray, 'fa' => null]];
            $n        = count($draws);
            $gap      = 2;
            $totalW   = $n * $circleD + ($n - 1) * $gap;
            $startCX  = $rightAreaX + ($rightW - $totalW) / 2 + $circleR;
            $circleCY = $y + $cardH / 2;
            foreach ($draws as $i => $sel) {
                $circleCX = $startCX + $i * ($circleD + $gap);
                $this->drawAnswerCircle($pdf, $circleCX, $circleCY, $circleR, $sel['abbrev'], $sel['rgb'], $sel['fa'] ?? null);
            }

        } elseif ($isPercentage || $isRange || $isDuration) {
            // Numeric value: large bold text centered in right column (no circle)
            $display = $numericVal !== '' ? $numericVal : '-';
            $rgb     = $isPercentage ? $this->colorTeal : $this->colorGray;
            $len     = mb_strlen($display);
            $fs      = $len >= 6 ? 10 : ($len >= 4 ? 12 : 14);
            $textH   = $fs * 0.35;
            $pdf->SetTextColor(...$rgb);
            $pdf->SetFont('', 'B', $fs);
            $pdf->SetXY($rightAreaX, $y + $cardH / 2 - $textH - 0.5);
            $pdf->Cell($rightW, $textH * 2 + 1, $display, 0, 0, 'C');
            $pdf->SetTextColor(0, 0, 0);

        } elseif ($isText && $answerText !== '') {
            // Text answer: right column with label + wrapped answer
            $pdf->SetTextColor(...$this->colorTeal);
            $pdf->SetFont('', 'B', 7);
            $pdf->SetXY($rightAreaX + 3, $y + $innerPad);
            $pdf->Cell($textColW - 6, 3.5, $outputLangs->transnoentities('Answer'), 0, 0, 'L');
            $pdf->SetTextColor(...$this->colorBlack);
            $pdf->SetFont('', '', 7);
            $ansRowY = $y + $innerPad + 4;
            $pdf->SetXY($rightAreaX + 3, $ansRowY);
            $pdf->MultiCell($textColW - 6, 4, $answerText, 0, 'L', 0, 0, $rightAreaX + 3, $ansRowY, true, 0, false, true, $cardH - $innerPad - 4.5, 'T', false);
        }

        // ── Left content (ref · label · desc · obs) ───────────────────────────
        $pdf->SetTextColor(...$this->colorNavy);
        $pdf->SetFont('', 'B', 8);
        $pdf->SetXY($x + 6, $y + $innerPad);
        $pdf->Cell(40, 4, $question->ref, 0, 0, 'L');

        $rowY = $y + $innerPad + 4.5;
        $pdf->SetTextColor(...$this->colorBlack);
        $pdf->SetFont('', '', 8);
        $pdf->SetXY($x + 6, $rowY);
        $pdf->MultiCell($textAreaW, 4, $question->label, 0, 'L', 0, 0, $x + 6, $rowY, true, 0, false, true, $cardH, 'T', false);
        $rowY += $titleH;

        if (!empty($desc)) {
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->SetFont('', '', 7);
            $pdf->SetXY($x + 6, $rowY);
            $pdf->MultiCell($textAreaW, 3.5, $desc, 0, 'L', 0, 0, $x + 6, $rowY, true, 0, false, true, $cardH, 'T', false);
            $rowY += $descH + 1;
        }

        if (!empty($obsText)) {
            $rowY += 1;
            $pdf->SetTextColor(...$this->colorTeal);
            $pdf->SetFont('', 'B', 7);
            $pdf->SetXY($x + 6, $rowY);
            $pdf->Cell($obsLabelW, 3.5, $outputLangs->transnoentities('PDFControlCommentLabel'), 0, 0, 'L');
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->SetFont('', '', 7);
            $pdf->SetXY($x + 6 + $obsLabelW, $rowY);
            $pdf->MultiCell($textAreaW - $obsLabelW, 3.5, $obsText, 0, 'L', 0, 0, $x + 6 + $obsLabelW, $rowY, true, 0, false, true, $cardH, 'T', false);
        }

        $pdf->SetY($y + $cardH);

        // Photos row
        if ($hasPhotos) {
            $this->checkPageBreak($pdf, $photoRowH + 2);
            $photoY = $pdf->GetY();
            $pdf->SetDrawColor(220, 224, 228);
            $pdf->Rect($x, $photoY, $usableW, $photoRowH);

            $maxPer = 4;
            $imgW   = ($usableW - 10) / $maxPer;
            $imgH   = $photoRowH - 4;
            $posX   = $x + 3;
            $posY   = $photoY + 2;
            $i      = 0;

            foreach ($photos as $img) {
                clearstatcache();
                if ($i >= $maxPer) {
                    break;
                }
                if (file_exists($img)) {
                    $info = @getimagesize($img);
                    if ($info && $info[0] > 0 && $info[1] > 0) {
                        $scale = min($imgW / $info[0], $imgH / $info[1]);
                        $dW    = $info[0] * $scale;
                        $dH    = $info[1] * $scale;
                    } else {
                        $dW = $imgW;
                        $dH = $imgH;
                    }
                    $pdf->Image($img, $posX, $posY, $dW, $dH, '', '', '', false, 300);
                    $posX += $imgW + 2;
                    $i++;
                }
            }
            $pdf->SetY($photoY + $photoRowH);
        }

        $pdf->SetY($pdf->GetY() + 1);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(128, 128, 128);
    }

    /**
     * Draw the answer of a PhotoMultiple question : a table with one row per photo, its comment and its status
     *
     * @param  TCPDF      $pdf         PDF
     * @param  array      $rows        Rows returned by digiquali_photo_multiple_get_rows()
     * @param  Translate  $outputLangs Output langs
     * @return void
     */
    private function drawPhotoMultipleTable($pdf, array $rows, $outputLangs): void
    {
        if (empty($rows)) {
            return;
        }

        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;
        $photoW  = 40;
        // Wide enough for the longest status label, "A réparer"
        $statusW = 26;
        $commentW = $usableW - $photoW - $statusW;
        $headerH = 6;
        $minRowH = 32;
        $pad     = 2;

        $statusColors = array_map(fn ($statusInfo) => $this->hexToRgb($statusInfo['color']), digiquali_photo_multiple_get_statuses());

        $drawHeader = function () use ($pdf, $x, $photoW, $commentW, $statusW, $headerH, $outputLangs) {
            $y = $pdf->GetY();
            $this->fillRect($pdf, $x, $y, $photoW + $commentW + $statusW, $headerH, $this->colorLight);
            $pdf->SetDrawColor(220, 224, 228);
            $pdf->SetTextColor(...$this->colorNavy);
            $pdf->SetFont('', 'B', 7.5);
            $pdf->SetXY($x, $y);
            $pdf->Cell($photoW, $headerH, $outputLangs->transnoentities('PhotoMultipleImage'), 1, 0, 'C');
            $pdf->Cell($commentW, $headerH, $outputLangs->transnoentities('PhotoMultipleComment'), 1, 0, 'C');
            $pdf->Cell($statusW, $headerH, $outputLangs->transnoentities('PhotoMultipleStatus'), 1, 0, 'C');
            $pdf->SetY($y + $headerH);
        };

        $this->checkPageBreak($pdf, $headerH + $minRowH);
        $drawHeader();

        foreach ($rows as $row) {
            $comment = $this->cleanText($row['comment']);

            $pdf->SetFont('', '', 7.5);
            $rowH = max($minRowH, ($comment !== '' ? $pdf->getStringHeight($commentW - 2 * $pad, $comment) : 0) + 2 * $pad);

            // A row is never split, and the header follows it onto the new page
            $pageBefore = $pdf->getPage();
            $this->checkPageBreak($pdf, $rowH);
            if ($pdf->getPage() != $pageBefore) {
                $drawHeader();
            }
            $y = $pdf->GetY();

            $pdf->SetDrawColor(220, 224, 228);
            $pdf->Rect($x, $y, $photoW, $rowH);
            $pdf->Rect($x + $photoW, $y, $commentW, $rowH);
            $pdf->Rect($x + $photoW + $commentW, $y, $statusW, $rowH);

            // The small thumb is enough at this size, and keeps the document light
            $thumbName = saturne_get_thumb_name($row['name'], 'small', dirname($row['path']));
            $image     = is_string($thumbName) && is_readable(dirname($row['path']) . '/thumbs/' . $thumbName) ? dirname($row['path']) . '/thumbs/' . $thumbName : $row['path'];
            $info      = @getimagesize($image);
            if ($info && $info[0] > 0 && $info[1] > 0) {
                $boxW  = $photoW - 2 * $pad;
                $boxH  = $rowH - 2 * $pad;
                $scale = min($boxW / $info[0], $boxH / $info[1]);
                $imgW  = $info[0] * $scale;
                $imgH  = $info[1] * $scale;
                $pdf->Image($image, $x + ($photoW - $imgW) / 2, $y + ($rowH - $imgH) / 2, $imgW, $imgH, '', '', '', false, 300);
            }

            $pdf->SetTextColor(...$this->colorBlack);
            $pdf->SetFont('', '', 7.5);
            $pdf->MultiCell($commentW - 2 * $pad, $rowH - 2 * $pad, ($comment !== '' ? $comment : '-'), 0, 'L', false, 0, $x + $photoW + $pad, $y + $pad, true, 0, false, true, $rowH - 2 * $pad, 'M', false);

            if (isset($statusColors[$row['status']])) {
                $badgeW = $statusW - 6;
                $badgeH = 6;
                $badgeX = $x + $photoW + $commentW + 3;
                $badgeY = $y + ($rowH - $badgeH) / 2;
                $pdf->SetFillColor(...$statusColors[$row['status']]);
                $pdf->RoundedRect($badgeX, $badgeY, $badgeW, $badgeH, 1.5, '1111', 'F');
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('', 'B', 8);
                $pdf->SetXY($badgeX, $badgeY);
                $pdf->Cell($badgeW, $badgeH, digiquali_photo_multiple_get_status_label($row['status'], $outputLangs), 0, 0, 'C');
            } else {
                $pdf->SetTextColor(...$this->colorGray);
                $pdf->SetFont('', '', 8);
                $pdf->SetXY($x + $photoW + $commentW, $y);
                $pdf->Cell($statusW, $rowH, '-', 0, 0, 'C');
            }

            $pdf->SetY($y + $rowH);
        }

        $pdf->SetY($pdf->GetY() + 1);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetDrawColor(128, 128, 128);
    }

    private function drawQuestionTasks($pdf, array $tasks, $outputLangs): void
    {
        if (empty($tasks)) {
            return;
        }

        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche + 4;
        $w       = $usableW - 4;
        $wRef    = 20;
        $wDate   = 25;
        $wProg   = 18;
        $wLabel  = $w - $wRef - $wDate - $wProg - 6;

        foreach ($tasks as $task) {
            $labelText = $task->label ?? '';

            // Compute the row height so long task names wrap instead of overflowing the row
            $pdf->SetFont('', '', 7);
            $rowH = max(6, $pdf->getStringHeight($wLabel, $labelText));

            $this->checkPageBreak($pdf, $rowH + 1);
            $sy = $pdf->GetY();

            $this->fillRect($pdf, $x, $sy, $w, $rowH, [255, 248, 225]);
            $this->fillRect($pdf, $x, $sy, 2, $rowH, [255, 152, 0]);

            $pdf->SetTextColor(180, 100, 0);
            $pdf->SetFont('', 'B', 7);
            $pdf->SetXY($x + 3, $sy + ($rowH - 4) / 2);
            $pdf->Cell($wRef, 4, $task->ref, 0, 0, 'L');

            $pdf->SetTextColor(...$this->colorBlack);
            $pdf->SetFont('', '', 7);
            $pdf->MultiCell($wLabel, 4, $labelText, 0, 'L', 0, 0, $x + 3 + $wRef, $sy + 1, true, 0, false, true, $rowH - 2, 'M', false);

            $dateStr = '';
            if (!empty($task->date_end)) {
                $dateStr = dol_print_date($task->date_end, 'day', 'auto', $outputLangs);
            } elseif (!empty($task->date_start)) {
                $dateStr = dol_print_date($task->date_start, 'day', 'auto', $outputLangs);
            }
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->SetFont('', '', 7);
            $pdf->SetXY($x + 3 + $wRef + $wLabel, $sy + ($rowH - 4) / 2);
            $pdf->Cell($wDate, 4, $dateStr, 0, 0, 'C');

            $prog    = (int)($task->progress ?? 0);
            $progRgb = $prog >= 100 ? [56, 161, 105] : ($prog > 0 ? [255, 152, 0] : [220, 53, 69]);
            $pdf->SetTextColor(...$progRgb);
            $pdf->SetFont('', 'B', 7);
            $pdf->SetXY($x + 3 + $wRef + $wLabel + $wDate, $sy + ($rowH - 4) / 2);
            $pdf->Cell($wProg, 4, $prog . '%', 0, 0, 'C');

            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetDrawColor(240, 220, 180);
            $pdf->Rect($x, $sy, $w, $rowH);
            $pdf->SetDrawColor(128, 128, 128);
            $pdf->SetY($sy + $rowH);
        }
        $pdf->SetY($pdf->GetY() + 1);
    }

    protected function drawActionPlanSection($pdf, array $questionsAndGroups, array $questionTasksMap, $outputLangs): void
    {
        $hasTasks = false;
        foreach ($questionTasksMap as $tasks) {
            if (!empty($tasks)) {
                $hasTasks = true;
                break;
            }
        }
        if (!$hasTasks) {
            return;
        }

        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;
        $x       = $this->marge_gauche;

        // Force new page for action plan
        $this->drawPageFooter($pdf);
        $pdf->AddPage();
        $this->drawTopRight($pdf);
        $pdf->SetY($this->marge_haute);

        $this->drawSectionBanner($pdf, $outputLangs->convToOutputCharset($outputLangs->transnoentities('ActionPlan')));
        $pdf->Ln(3);

        // Column widths
        $wTask  = 22;
        $wLabel = 65;
        $wQRef  = 25;
        $wDate  = 32;
        $wProg  = 15;
        $wNote  = $usableW - $wTask - $wLabel - $wQRef - $wDate - $wProg;

        // Table header
        $this->checkPageBreak($pdf, 8);
        $this->fillRect($pdf, $x, $pdf->GetY(), $usableW, 8, $this->colorTeal);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetFont('', 'B', 7);
        $cols = [
            ['w' => $wTask,  'text' => $outputLangs->transnoentities('Task')],
            ['w' => $wLabel, 'text' => $outputLangs->transnoentities('PDFControlCorrectiveAction')],
            ['w' => $wQRef,  'text' => $outputLangs->transnoentities('Question')],
            ['w' => $wDate,  'text' => $outputLangs->transnoentities('Deadline')],
            ['w' => $wNote,  'text' => $outputLangs->transnoentities('Comment')],
            ['w' => $wProg,  'text' => '%'],
        ];
        $hX = $x;
        foreach ($cols as $col) {
            $pdf->SetXY($hX, $pdf->GetY());
            $pdf->Cell($col['w'], 8, $col['text'], 1, 0, 'C');
            $hX += $col['w'];
        }
        $pdf->Ln(8);

        $rowIdx = 0;
        $pdf->SetDrawColor(210, 220, 230);
        foreach ($questionsAndGroups as $question) {
            if (!($question instanceof Question)) {
                continue;
            }
            $tasks = $questionTasksMap[$question->id] ?? [];
            if (empty($tasks)) {
                continue;
            }

            foreach ($tasks as $task) {
                $dateStr = '';
                if (!empty($task->date_end)) {
                    $dateStr = dol_print_date($task->date_end, 'day', 'auto', $outputLangs);
                } elseif (!empty($task->date_start)) {
                    $dateStr = dol_print_date($task->date_start, 'day', 'auto', $outputLangs);
                } elseif (!empty($task->date_c)) {
                    $dateStr = dol_print_date($task->date_c, 'day', 'auto', $outputLangs);
                }

                $noteText  = $this->cleanText($task->description ?? '');
                $labelText = $task->label ?? '';
                $qRef      = $question->ref;

                $pdf->SetFont('', '', 7.5);
                $rowH = max(8,
                    $pdf->getStringHeight($wLabel, $labelText),
                    $pdf->getStringHeight($wNote, $noteText)
                );

                $this->checkPageBreak($pdf, $rowH);
                $sy = $pdf->GetY();

                if ($rowIdx % 2 !== 0) {
                    $this->fillRect($pdf, $x, $sy, $usableW, $rowH, [245, 247, 250]);
                }
                $rowIdx++;

                $pdf->Rect($x, $sy, $usableW, $rowH);

                // Task ref
                $pdf->SetTextColor(...$this->colorTeal);
                $pdf->SetFont('', 'B', 7);
                $pdf->SetXY($x + 1, $sy + ($rowH - 4) / 2);
                $pdf->Cell($wTask - 2, 4, $task->ref, 0, 0, 'C');

                // Label
                $pdf->SetTextColor(...$this->colorBlack);
                $pdf->SetFont('', '', 7.5);
                $pdf->MultiCell($wLabel, 4, $labelText, 0, 'L', 0, 0, $x + $wTask, $sy + 2, true, 0, false, true, $rowH - 4, 'M', false);

                // Question ref
                $pdf->SetTextColor(...$this->colorGray);
                $pdf->SetFont('', '', 7);
                $pdf->SetXY($x + $wTask + $wLabel + 1, $sy + ($rowH - 4) / 2);
                $pdf->Cell($wQRef - 2, 4, $qRef, 0, 0, 'C');

                // Date
                $pdf->SetTextColor(...$this->colorBlack);
                $pdf->SetXY($x + $wTask + $wLabel + $wQRef + 1, $sy + ($rowH - 4) / 2);
                $pdf->Cell($wDate - 2, 4, $dateStr, 0, 0, 'C');

                // Note/description
                $pdf->SetTextColor(...$this->colorGray);
                $pdf->SetFont('', '', 7);
                $pdf->MultiCell($wNote, 4, $noteText, 0, 'L', 0, 0, $x + $wTask + $wLabel + $wQRef + $wDate, $sy + 2, true, 0, false, true, $rowH - 4, 'M', false);

                // Progress
                $prog    = (int)($task->progress ?? 0);
                $progRgb = $prog >= 100 ? [56, 161, 105] : ($prog > 0 ? [255, 152, 0] : [220, 53, 69]);
                $pdf->SetTextColor(...$progRgb);
                $pdf->SetFont('', 'B', 7.5);
                $pdf->SetXY($x + $usableW - $wProg + 1, $sy + ($rowH - 4) / 2);
                $pdf->Cell($wProg - 2, 4, $prog . '%', 0, 0, 'C');

                $pdf->SetTextColor(0, 0, 0);
                $pdf->Ln($rowH);
            }
        }
        $pdf->SetDrawColor(0, 0, 0);
    }

    protected function drawSignatureSection($pdf, array $signatures, string $title, array $roles, $outputLangs): void
    {
        $pageW   = $pdf->getPageWidth();
        $usableW = $pageW - $this->marge_gauche - $this->marge_droite;

        $this->drawSectionTitle($pdf, $outputLangs->convToOutputCharset($outputLangs->transnoentities($title)));

        // The columns share the usable width of the page, as the header band does: fixed in millimetres, they only
        // filled an A4 page with the default margins
        $columnRatio = $usableW / 190;
        $wName       = 55 * $columnRatio;
        $wPre        = 55 * $columnRatio;
        $wDate       = 35 * $columnRatio;
        $wSign       = 45 * $columnRatio;

        // Header
        $headerData = [
            ['w' => $wName, 'text' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('LastName'))],
            ['w' => $wPre,  'text' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('FirstName'))],
            ['w' => $wDate, 'text' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('SignatureDate'))],
            ['w' => $wSign, 'text' => $outputLangs->convToOutputCharset($outputLangs->transnoentities('Signature'))],
        ];

        $this->checkPageBreak($pdf, 10);
        $this->fillRect($pdf, $this->marge_gauche, $pdf->GetY(), $usableW, 8, $this->colorTeal);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetFont('', 'B', 8);
        $hX = $this->marge_gauche;
        foreach ($headerData as $hCol) {
            $pdf->SetXY($hX, $pdf->GetY());
            $pdf->Cell($hCol['w'], 8, $hCol['text'], 1, 0, 'C', false);
            $hX += $hCol['w'];
        }
        $pdf->Ln(8);

        $found  = false;
        $rowIdx = 0;
        $pdf->SetFont('', '', 8);
        $pdf->SetTextColor(...$this->colorBlack);
        $pdf->SetDrawColor(210, 220, 230);

        foreach ($signatures as $sig) {
            if (!in_array($sig->role, $roles)) {
                continue;
            }
            $found  = true;
            $height = max(20, $pdf->getStringHeight($wName, $sig->lastname));
            $this->checkPageBreak($pdf, $height);

            $sx = $this->marge_gauche;
            $sy = $pdf->GetY();

            if ($rowIdx % 2 !== 0) {
                $this->fillRect($pdf, $sx, $sy, $usableW, $height, [245, 247, 250]);
            }
            $rowIdx++;

            $pdf->MultiCell($wName, $height, $sig->lastname,  1, 'C', 0, 0, $sx,              $sy, true, 0, false, true, $height, 'M', false);
            $pdf->MultiCell($wPre,  $height, $sig->firstname, 1, 'C', 0, 0, $sx + $wName,     $sy, true, 0, false, true, $height, 'M', false);
            $pdf->MultiCell($wDate, $height, dol_print_date($sig->signature_date, 'day', 'auto', $outputLangs), 1, 'C', 0, 0, $sx + $wName + $wPre, $sy, true, 0, false, true, $height, 'M', false);

            if (!empty($sig->signature)) {
                $encoded = explode(',', $sig->signature);
                $img     = base64_decode($encoded[1] ?? $encoded[0]);
                $pdf->Image('@' . $img, $sx + $wName + $wPre + $wDate, $sy, $wSign, $height, 'PNG', '', 'C', false, 300, '', false, false, 1);
                $pdf->SetXY($sx + $wName + $wPre + $wDate, $sy);
                $pdf->Cell($wSign, $height, '', 1);
            } else {
                $pdf->MultiCell($wSign, $height, 'N/A', 1, 'C', 0, 0, $sx + $wName + $wPre + $wDate, $sy, true, 0, false, true, $height, 'M', false);
            }
            $pdf->Ln($height);
        }

        if (!$found) {
            $pdf->SetTextColor(...$this->colorGray);
            $pdf->Cell($wName + $wPre + $wDate + $wSign, 8, $outputLangs->convToOutputCharset($outputLangs->transnoentities('NoData')), 1, 1, 'C');
        }
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetTextColor(0, 0, 0);
    }

    /**
     * Build the file name of the document, then get ready to write it : output langs and hooks
     *
     * @param  CommonObject $objectDocument Document object
     * @param  Translate    $outputLangs    Output langs
     * @param  CommonObject $object         Object of the document (control or survey)
     * @param  array        $moreparams     More parameters, see getMoreParam()
     * @return string|int                   Path of the file to write, -1 if its name can not be built
     */
    protected function prepareDocument($objectDocument, $outputLangs, $object, array $moreparams)
    {
        global $action, $langs, $hookmanager, $user;

        $moreparams['hideTemplateName'] = 1;
        if (empty($moreparams['user'])) {
            $moreparams['user'] = $user;
        }
        $file = $this->buildDocumentFilename($objectDocument, $outputLangs, $object, $moreparams);
        if (is_int($file) && $file < 0) {
            $this->error = $langs->transnoentities('ErrorFileNameCanNotBeBuilt');
            return -1;
        }

        $this->generatedFilename = basename($file);
        $this->documentLangs     = $outputLangs;
        $outputLangs->loadLangs(['main', 'other', 'users', 'projects', 'productbatch', 'saturne@saturne', 'object@saturne', 'signature@saturne', 'digiquali@digiquali']);
        $hookmanager->initHooks(['pdfgeneration']);
        $parameters = ['file' => $file, 'object' => $object, 'outputlangs' => $outputLangs];
        $hookmanager->executeHooks('beforePDFCreation', $parameters, $object, $action);

        return $file;
    }

    /**
     * Load the questions of the sheet, with the answer line, the answers, the tasks and the photos of each
     *
     * @param  CommonObject $object     Object of the document (control or survey)
     * @param  Sheet        $sheet      Sheet of the object
     * @param  CommonObject $lineObject Answer line of the object (ControlLine or SurveyLine)
     * @return array                    Questions and groups, questions by group, then per question id its line, answers,
     *                                  tasks and photos, and the number of questions and of answered questions
     */
    protected function loadQuestions($object, Sheet $sheet, $lineObject): array
    {
        $answerObj = new Answer($this->db);

        $questionsAndGroups = $sheet->fetchQuestionsAndGroups(null, 'digiquali_sheet', true);

        // Build ordered structure: [groupId => ['group' => QuestionGroup|null, 'questions' => []]]
        // Fetch only top-level items (no recursive expansion) so we can correctly separate
        // questions directly on the sheet from questions belonging to a group.
        $structuredGroups = [];
        $topLevelItems    = $sheet->fetchQuestionsAndGroups(null, 'digiquali_sheet', false);

        foreach ($topLevelItems as $item) {
            if ($item instanceof QuestionGroup) {
                $groupQuestions = [];
                $subItems       = $sheet->fetchQuestionsAndGroups($item->id, 'digiquali_questiongroup', true);
                foreach ($subItems as $sub) {
                    if ($sub instanceof Question) {
                        $groupQuestions[] = $sub;
                    }
                }
                $structuredGroups[$item->id] = ['group' => $item, 'questions' => $groupQuestions];
            } elseif ($item instanceof Question) {
                if (!isset($structuredGroups['ungrouped'])) {
                    $structuredGroups['ungrouped'] = ['group' => null, 'questions' => []];
                }
                $structuredGroups['ungrouped']['questions'][] = $item;
            }
        }

        // Fetch answer lines and answers per question
        $lineByQuestion    = [];
        $answersByQuestion = [];
        $totalQuestions    = 0;
        $answeredQuestions = 0;

        foreach ($questionsAndGroups as $item) {
            if (!($item instanceof Question)) {
                continue;
            }
            $totalQuestions++;
            $lines = $lineObject->fetchFromParentWithQuestion((int)$object->id, (int)$item->id);
            $cl    = is_array($lines) && !empty($lines) ? reset($lines) : null;
            $lineByQuestion[$item->id] = $cl;
            if (!empty($cl) && $cl->answer !== null && $cl->answer !== '') {
                $answeredQuestions++;
            }
            $answers = $answerObj->fetchAll('', 'position', 0, 0, ['customsql' => 't.fk_question = ' . (int)$item->id]);
            $answersByQuestion[$item->id] = is_array($answers) ? $answers : [];
        }

        // Fetch tasks linked to each answer line (action plan)
        // Use direct SQL on llx_element_element to avoid fetchObjectLinked SQL errors (actioncomm join issue)
        $questionTasksMap = [];
        foreach ($questionsAndGroups as $item) {
            if (!($item instanceof Question)) {
                continue;
            }
            $cl = $lineByQuestion[$item->id] ?? null;
            if (empty($cl)) {
                $questionTasksMap[$item->id] = [];
                continue;
            }

            $clId  = (int)$cl->id;
            $sql   = 'SELECT fk_source AS task_id FROM ' . MAIN_DB_PREFIX . 'element_element';
            $sql  .= " WHERE sourcetype = 'project_task' AND fk_target = " . $clId . " AND targettype = '" . $this->db->escape($lineObject->element) . "'";
            $sql  .= ' UNION ';
            $sql  .= 'SELECT fk_target AS task_id FROM ' . MAIN_DB_PREFIX . 'element_element';
            $sql  .= " WHERE targettype = 'project_task' AND fk_source = " . $clId . " AND sourcetype = '" . $this->db->escape($lineObject->element) . "'";
            $resql = $this->db->query($sql);

            $tasks = [];
            if ($resql) {
                while ($row = $this->db->fetch_object($resql)) {
                    $task = new Task($this->db);
                    if ($task->fetch((int)$row->task_id) > 0) {
                        $tasks[] = $task;
                    }
                }
            }
            $questionTasksMap[$item->id] = $tasks;
        }

        // Fetch photos per question
        $multdirOutput     = getMultidirOutput($object, $object->module);
        $questionPhotosMap = [];

        foreach ($questionsAndGroups as $item) {
            if (!($item instanceof Question)) {
                continue;
            }
            $photoPath = $multdirOutput . '/' . $object->element . '/' . $object->ref . '/answer_photo/' . $item->ref;
            $photos    = [];
            if (is_dir($photoPath)) {
                $files = array_values(array_diff(scandir($photoPath), ['.', '..', 'thumbs']));
                foreach ($files as $photoFile) {
                    $fullPath = realpath($photoPath . '/' . $photoFile);
                    // Only photos that can be drawn: otherwise the question gets an empty row of photos
                    if ($fullPath && $this->isDrawableImage($fullPath)) {
                        $thumb = saturne_get_thumb_name($photoFile, 'small', $photoPath);
                        if (is_string($thumb) && $this->isDrawableImage($photoPath . '/thumbs/' . $thumb)) {
                            $photos[] = $photoPath . '/thumbs/' . $thumb;
                        }
                    }
                }
            }
            $questionPhotosMap[$item->id] = $photos;
        }

        return [
            'questionsAndGroups' => $questionsAndGroups,
            'structuredGroups'   => $structuredGroups,
            'lines'              => $lineByQuestion,
            'answers'            => $answersByQuestion,
            'tasks'              => $questionTasksMap,
            'photos'             => $questionPhotosMap,
            'total'              => $totalQuestions,
            'answered'           => $answeredQuestions,
        ];
    }

    /**
     * Create the PDF, with the FontAwesome font of the pictograms
     *
     * @param  CommonObject $object      Object of the document (control or survey)
     * @param  Translate    $outputLangs Output langs
     * @return TCPDF                     PDF
     */
    protected function createPdf($object, $outputLangs)
    {
        global $user;

        pdf_getInstance($this->format); // charge les constantes TCPDF et tcpdf.php

        // Load FontAwesome Solid for picto rendering in circles. The font is generated once in the data directory:
        // the TCPDF font folder of the core is code, may be read-only and is replaced on each core upgrade
        $faFontPath = DOL_DOCUMENT_ROOT . '/public/theme/common/fontawesome-5/webfonts/fa-solid-900.ttf';
        $faFontDir  = DOL_DATA_ROOT . '/digiquali/temp/fonts/';
        if (file_exists($faFontPath) && class_exists('TCPDF_FONTS') && dol_mkdir($faFontDir) >= 0) {
            try {
                $faFontName       = @TCPDF_FONTS::addTTFfont($faFontPath, 'TrueTypeUnicode', '', 32, $faFontDir);
                $this->faFontName = (string) $faFontName;
            } catch (Exception $e) {
                $this->faFontName = '';
            }
            // TCPDF::AddFont() destroys the PDF on a missing definition file: only a font really written is declared
            if (!empty($this->faFontName) && !file_exists($faFontDir . $this->faFontName . '.php')) {
                $this->faFontName = '';
            }
        }

        $pdfa = getDolGlobalInt('PDF_USE_A', 0);
        $pdf  = new TCPDF('P', 'mm', $this->format, true, 'UTF-8', false, $pdfa);
        if (!empty($this->faFontName)) {
            $pdf->AddFont($this->faFontName, '', $faFontDir . $this->faFontName . '.php');
        }

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->Open();
        $pdf->SetFont(pdf_getPDFFont($outputLangs));
        $pdf->SetDrawColor(128, 128, 128);
        $pdf->SetTitle($outputLangs->convToOutputCharset($this->document_type));
        $pdf->SetSubject($outputLangs->transnoentities($this->document_type));
        $pdf->SetCreator('Dolibarr ' . DOL_VERSION);
        $pdf->SetAuthor($outputLangs->convToOutputCharset($user->getFullName($outputLangs)));
        $pdf->SetKeyWords($outputLangs->convToOutputCharset($object->ref) . ' ' . $outputLangs->transnoentities($this->document_type));
        $pdf->SetMargins($this->marge_gauche, $this->marge_haute, $this->marge_droite);
        $pdf->SetAutoPageBreak(1, $this->marge_basse + 8);

        return $pdf;
    }

    /**
     * Draw the questions, group by group : the card of each question with its photos, then its tasks
     *
     * @param  TCPDF        $pdf         PDF
     * @param  CommonObject $object      Object of the document (control or survey)
     * @param  array        $questions   Questions returned by loadQuestions()
     * @param  Translate    $outputLangs Output langs
     * @return void
     */
    protected function drawQuestionsSection($pdf, $object, array $questions, $outputLangs): void
    {
        $lineByQuestion    = $questions['lines'];
        $answersByQuestion = $questions['answers'];

        $this->checkPageBreak($pdf, 12);
        $pdf->SetTextColor(...$this->colorTeal);
        $pdf->SetFont('', 'B', 11);
        $pdf->SetX($this->marge_gauche);
        $pdf->Cell(0, 7, $outputLangs->transnoentities('PDFControlQuestionDetails'), 0, 1, 'L');
        $pdf->Ln(2);
        $pdf->SetTextColor(0, 0, 0);

        foreach ($questions['structuredGroups'] as $groupData) {
            $group          = $groupData['group'];
            $groupQuestions = $groupData['questions'];

            if (empty($groupQuestions)) {
                continue;
            }

            // Build group stats (choice-type questions only) — ['abbrev' => ['count' => N, 'rgb' => [R,G,B]]]
            $groupStats = [];
            foreach ($groupQuestions as $q) {
                if (!$this->isChoiceType($q->type)) {
                    continue;
                }
                $cl          = $lineByQuestion[$q->id] ?? null;
                $pictogram   = null;
                $answerColor = null;
                if (!empty($cl) && !empty($cl->answer) && $cl->answer !== '0') {
                    $positions = array_map('trim', explode(',', (string)$cl->answer));
                    foreach ($answersByQuestion[$q->id] ?? [] as $ans) {
                        if (in_array((string)$ans->position, $positions, true)) {
                            $pictogram   = $ans->pictogram;
                            $answerColor = $ans->color;
                            break;
                        }
                    }
                }
                $cfg    = $this->getAnswerConfig($pictogram);
                $abbrev = $cfg['abbrev'];
                $rgb    = !empty($answerColor) ? $this->hexToRgb($answerColor) : $cfg['rgb'];
                if (!isset($groupStats[$abbrev])) {
                    $groupStats[$abbrev] = ['count' => 0, 'rgb' => $rgb];
                }
                $groupStats[$abbrev]['count']++;
            }

            if ($group !== null) {
                $this->drawGroupBanner($pdf, $outputLangs->transnoentities('PDFControlGroup', $group->label), count($groupQuestions) . ' ' . $outputLangs->transnoentities('Questions'), $groupStats);
            }

            foreach ($groupQuestions as $question) {
                $cl          = $lineByQuestion[$question->id] ?? null;
                $pictogram   = null;
                $answerColor = null;
                if ($this->isChoiceType($question->type) && !empty($cl) && !empty($cl->answer) && $cl->answer !== '0') {
                    $positions = array_map('trim', explode(',', (string)$cl->answer));
                    foreach ($answersByQuestion[$question->id] ?? [] as $ans) {
                        if (in_array((string)$ans->position, $positions, true)) {
                            $pictogram   = $ans->pictogram;
                            $answerColor = $ans->color;
                            break;
                        }
                    }
                }
                if ($question->type == Question::TYPE_PHOTO_MULTIPLE) {
                    // The photos are the answer : they come in its table, each with its comment and status, not in the strip of thumbs
                    $this->drawQuestionCard($pdf, $question, $cl, $pictogram, $answerColor, [], $outputLangs, $answersByQuestion[$question->id] ?? []);
                    $this->drawPhotoMultipleTable($pdf, digiquali_photo_multiple_get_rows($object, $question, $cl->answer ?? ''), $outputLangs);
                } else {
                    $this->drawQuestionCard($pdf, $question, $cl, $pictogram, $answerColor, $questions['photos'][$question->id] ?? [], $outputLangs, $answersByQuestion[$question->id] ?? []);
                }
                $this->drawQuestionTasks($pdf, $questions['tasks'][$question->id] ?? [], $outputLangs);
            }

            $pdf->Ln(1);
        }
    }

    /**
     * Close the last page, then write the PDF on disk
     *
     * @param  TCPDF  $pdf  PDF
     * @param  string $file Path of the file
     * @return int          1 if OK, -1 if KO
     */
    protected function saveDocument($pdf, string $file): int
    {
        // ── Last page footer ─────────────────────────────────────────────────

        $this->drawPageFooter($pdf);

        try {
            $pdf->Output($file, 'F');
        } catch (Exception $exception) {
            $this->error = 'Error generating PDF: ' . $exception->getMessage();
            return -1;
        }

        $this->result = ['fullpath' => $file];
        return 1;
    }

    /**
     * Write the PDF file to disk
     *
     * @param Object $objectDocument Object to generate (ex: control)
     * @param Translate $outputLangs Lang object
     * @param string $srcTemplatePath
     * @param int $hidedetails
     * @param int $hidedesc
     * @param int $hideref
     * @param null|array $moreparams
     * @return int                         1=OK, <0=KO
     */
    public function write_file($objectDocument, $outputLangs, $srcTemplatePath = '', $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = array()): int
    {
        $moreparams = self::getMoreParam($objectDocument, $moreparams);

        $control = $moreparams['object'] ?? null;
        if (empty($control)) {
            $this->error = 'MissingControlObject';
            return -1;
        }

        $file = $this->prepareDocument($objectDocument, $outputLangs, $control, $moreparams);
        if (is_int($file)) {
            return -1;
        }

        // ── Load related objects ─────────────────────────────────────────────

        $sheet            = new Sheet($this->db);
        $project          = new Project($this->db);
        $saturneSignature = new SaturneSignature($this->db);
        $controlEquipment = new ControlEquipment($this->db);
        $productLot       = new Productlot($this->db);

        $sheet->fetch($control->fk_sheet);
        $project->fetch($control->projectid);
        $signatures        = $saturneSignature->fetchSignatories($control->id, $control->element);
        $controlEquipments = $controlEquipment->fetchFromParent($control->id);

        // Linked element for synthesis header
        $objectsMetadata = saturne_get_objects_metadata();
        $control->fetchObjectLinked('', '', $control->id, 'digiquali_control');
        $linkedObjectType = key($control->linkedObjects);
        $linkedObjectText = '';
        // No test on 'conf': it is only filled by a hook in some contexts (control card, list...), and the control is linked to the object anyway
        foreach ($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['link_name'] != $linkedObjectType || empty($control->linkedObjects[$objectMetadata['link_name']])) {
                continue;
            }
            $linkedObject = reset($control->linkedObjects[$objectMetadata['link_name']]);
            $linkedObjectText = $this->getLinkedObjectText($linkedObject, $objectMetadata, $outputLangs);
            break;
        }

        // ── Questions & groups ───────────────────────────────────────────────

        $questions = $this->loadQuestions($control, $sheet, new ControlLine($this->db));

        // ── Create PDF instance ──────────────────────────────────────────────

        $pdf = $this->createPdf($control, $outputLangs);

        // ── Page 1: synthesis ────────────────────────────────────────────────

        $pdf->AddPage();
        $this->drawTopRight($pdf);
        $this->drawTitleArea($pdf, $control, $sheet, $project, $questions['total'], $outputLangs);
        $this->drawSectionBanner($pdf, $outputLangs->transnoentities('PDFControlSummary'));
        [$cellData, $result] = $this->getControlSynthesis($control, $project, $linkedObjectText, $signatures, $questions['total'], $questions['answered'], $outputLangs);
        $this->drawSynthesisSection($pdf, $control, $cellData, $result, $outputLangs);

        // ── Questions section ────────────────────────────────────────────────

        $this->drawQuestionsSection($pdf, $control, $questions, $outputLangs);

        // ── Equipment section ────────────────────────────────────────────────

        // fetchFromParent() returns -1 when the query fails, as it does for the specimen, made on an unsaved control
        if (is_array($controlEquipments) && !empty($controlEquipments)) {
            $this->checkPageBreak($pdf, 30);
            $pdf->Ln(5);

            $pageW   = $pdf->getPageWidth();
            $usableW = $pageW - $this->marge_gauche - $this->marge_droite;

            $this->drawSectionTitle($pdf, $outputLangs->convToOutputCharset($outputLangs->transnoentities('ControlEquipementList')));

            $wRef    = 25;
            $wLib    = 35;
            $wLot    = 30;
            $wDesc   = 50;
            $wDluo   = 20;
            $wRest   = $usableW - $wRef - $wLib - $wLot - $wDesc - $wDluo;

            $equipHeaders = [
                ['w' => $wRef,  'text' => $outputLangs->transnoentities('Ref') . "\n" . $outputLangs->transnoentities('Equipement')],
                ['w' => $wLib,  'text' => $outputLangs->transnoentities('Label')],
                ['w' => $wLot,  'text' => $outputLangs->transnoentities('Ref') . "\n" . $outputLangs->transnoentities('batch_number')],
                ['w' => $wDesc, 'text' => $outputLangs->transnoentities('Description')],
                ['w' => $wDluo, 'text' => $outputLangs->transnoentities('OptimalExpirationDate')],
                ['w' => $wRest, 'text' => $outputLangs->transnoentities('EstimatedLife')],
            ];

            $this->checkPageBreak($pdf, 10);
            $this->fillRect($pdf, $this->marge_gauche, $pdf->GetY(), $usableW, 8, $this->colorTeal);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetDrawColor(255, 255, 255);
            $pdf->SetFont('', 'B', 7.5);
            $hX = $this->marge_gauche;
            foreach ($equipHeaders as $hCol) {
                $pdf->writeHTMLCell($hCol['w'], 8, $hX, $pdf->GetY(), '<div style="text-align:center;">' . nl2br($hCol['text']) . '</div>', 1, 0, false, true, 'C', true);
                $hX += $hCol['w'];
            }
            $pdf->Ln(8);

            $pdf->SetFont('', '', 8);
            $pdf->SetTextColor(...$this->colorBlack);
            $pdf->SetDrawColor(210, 220, 230);
            $rowIdx = 0;

            foreach ($controlEquipments as $equip) {
                $equipData = json_decode($equip->json);
                $productLot->fetch($equip->fk_lot);

                $h  = max(8, $pdf->getStringHeight($wDesc, $equipData->description ?? ''));
                $sx = $this->marge_gauche;
                $sy = $pdf->GetY();

                $this->checkPageBreak($pdf, $h);
                if ($rowIdx % 2 !== 0) {
                    $this->fillRect($pdf, $sx, $sy, $usableW, $h, [245, 247, 250]);
                }
                $rowIdx++;

                $pdf->MultiCell($wRef,  $h, $equip->ref,                   1, 'C', 0, 0, $sx,                                              $sy, true, 0, false, true, $h, 'M');
                $pdf->MultiCell($wLib,  $h, $equipData->label ?? '',        1, 'L', 0, 0, $sx + $wRef,                                    $sy, true, 0, false, true, $h, 'M');
                $pdf->MultiCell($wLot,  $h, $productLot->batch ?? '',       1, 'C', 0, 0, $sx + $wRef + $wLib,                            $sy, true, 0, false, true, $h, 'M');
                $pdf->MultiCell($wDesc, $h, $equipData->description ?? '',  1, 'L', 0, 0, $sx + $wRef + $wLib + $wLot,                    $sy, true, 0, false, true, $h, 'M');
                $pdf->MultiCell($wDluo, $h, dol_print_date($equipData->dluo ?? null, 'day', 'auto', $outputLangs), 1, 'C', 0, 0, $sx + $wRef + $wLib + $wLot + $wDesc,      $sy, true, 0, false, true, $h, 'M');
                $pdf->MultiCell($wRest, $h, $equipData->lifetime ?? '',     1, 'C', 0, 0, $sx + $wRef + $wLib + $wLot + $wDesc + $wDluo, $sy, true, 0, false, true, $h, 'M');
                $pdf->Ln($h);
            }
            $pdf->SetDrawColor(0, 0, 0);
        }

        // ── Signatures ───────────────────────────────────────────────────────

        $pdf->Ln(8);
        $this->checkPageBreak($pdf, 40);
        $this->drawSignatureSection($pdf, $signatures, 'LinkedContactsControl', ['ExtSocietyAttendant', 'Attendant'], $outputLangs);
        $pdf->Ln(8);
        $this->checkPageBreak($pdf, 40);
        $this->drawSignatureSection($pdf, $signatures, 'LinkedControllerControl', ['Controller'], $outputLangs);

        // ── Plan d'action (dernière page) ────────────────────────────────────

        $this->drawActionPlanSection($pdf, $questions['questionsAndGroups'], $questions['tasks'], $outputLangs);

        return $this->saveDocument($pdf, $file);
    }
}
