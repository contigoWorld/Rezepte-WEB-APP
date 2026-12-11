<?php
/*
  EAT SMART. AGE SLOW. – Winter-Edition (Atelier for Food)
  © 2026 Stefan Schlegel. Alle Rechte vorbehalten.

  Geschenkkarte als PDF (A5 quer), ohne Zusatzbibliothek.
  Hintergrund ist das gestaltete Motiv api/assets/geschenkkarte.jpg (ohne Code, erzeugt aus
  _tools/geschenkkarte-vorlage.html). Darauf werden Code und Einlöse-Adresse als Text gesetzt.
*/
declare(strict_types=1);

const GC_W = 595.28;   // A5 quer, Breite in pt
const GC_H = 419.53;   // Höhe in pt
// Mittelpunkt der rechten Hälfte und Grundlinien (in pt von oben), passend zur Vorlage.
const GC_CX = 446.46;
const GC_CODE_Y = 301.0;
const GC_URL_Y  = 353.0;

function gc_helvetica_width(string $s, float $size, float $tracking): float
{
    static $w = [
        'A'=>667,'B'=>667,'C'=>722,'D'=>722,'E'=>667,'F'=>611,'G'=>778,'H'=>722,'I'=>278,'J'=>500,'K'=>667,
        'L'=>556,'M'=>833,'N'=>722,'O'=>778,'P'=>667,'Q'=>778,'R'=>722,'S'=>667,'T'=>611,'U'=>722,'V'=>667,
        'W'=>944,'X'=>667,'Y'=>667,'Z'=>611,'-'=>333,' '=>278,'.'=>278,'/'=>278,':'=>278,'_'=>556,
        'a'=>556,'b'=>556,'c'=>500,'d'=>556,'e'=>556,'f'=>278,'g'=>556,'h'=>556,'i'=>222,'j'=>222,'k'=>500,
        'l'=>222,'m'=>833,'n'=>556,'o'=>556,'p'=>556,'q'=>556,'r'=>333,'s'=>500,'t'=>278,'u'=>556,'v'=>500,
        'w'=>722,'x'=>500,'y'=>500,'z'=>500,
    ];
    $sum = 0.0;
    $n = strlen($s);
    for ($i = 0; $i < $n; $i++) { $sum += $w[$s[$i]] ?? ($s[$i] >= '0' && $s[$i] <= '9' ? 556 : 556); }
    return $sum * $size / 1000 + max(0, $n - 1) * $tracking;
}

function gc_text(string $s, string $font, float $size, float $tracking, float $cx, float $yTop, string $rgb): string
{
    $s = preg_replace('/[^\x20-\x7E]/', '', $s); // nur einfache Zeichen (Code und Adresse)
    $x = $cx - gc_helvetica_width($s, $size, $tracking) / 2;
    $y = GC_H - $yTop;
    $esc = strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
    return sprintf("BT /%s %.2F Tf %.2F Tc %s rg %.2F %.2F Td (%s) Tj ET\n", $font, $size, $tracking, $rgb, $x, $y, $esc);
}

function giftcard_pdf(string $code): string
{
    $jpg = file_get_contents(__DIR__ . '/../assets/geschenkkarte.jpg');
    $info = getimagesizefromstring($jpg);
    [$iw, $ih] = [$info[0], $info[1]];

    $host = preg_replace('#^https?://#', '', rtrim((string) cfg('base_url'), '/'));
    $content = sprintf("q %.2F 0 0 %.2F 0 0 cm /Im1 Do Q\n", GC_W, GC_H)
        . gc_text($code, 'F1', 13.5, 1.6, GC_CX, GC_CODE_Y, '0.953 0.914 0.894')
        . gc_text($host . '/einloesen.html', 'F2', 7.5, 0.4, GC_CX, GC_URL_Y, '0.816 0.722 0.659');

    $objs = [];
    $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objs[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objs[3] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> /XObject << /Im1 7 0 R >> >> /Contents 4 0 R >>', GC_W, GC_H);
    $objs[4] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
    $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objs[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objs[7] = "<< /Type /XObject /Subtype /Image /Width $iw /Height $ih /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($jpg) . " >>\nstream\n" . $jpg . "\nendstream";
    $objs[8] = '<< /Title (Geschenkkarte Winter-Edition) /Author (Atelier for Food) /Producer (Atelier for Food) >>';

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objs as $n => $body) {
        $offsets[$n] = strlen($pdf);
        $pdf .= "$n 0 obj\n$body\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $o) { $pdf .= sprintf("%010d 00000 n \n", $o); }
    $pdf .= 'trailer << /Size ' . (count($objs) + 1) . " /Root 1 0 R /Info 8 0 R >>\nstartxref\n$xref\n%%EOF\n";
    return $pdf;
}
