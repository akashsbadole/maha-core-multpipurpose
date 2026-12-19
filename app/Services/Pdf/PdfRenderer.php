<?php

namespace App\Services\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * HTML -> PDF with mPDF, which shapes Devanagari (conjuncts, matras) correctly. The bundled
 * Mukta font covers Marathi, English and the rupee sign. (The newer Noto Sans Devanagari
 * fails to load in mPDF 8.2: "GPOS Lookup Type 5, Format 3 not supported".)
 */
class PdfRenderer
{
    public const FONT = 'mukta';

    public function __construct(
        private readonly string $tempDir,
        private readonly string $fontDir,
    ) {}

    public static function available(): bool
    {
        return class_exists(Mpdf::class);
    }

    public function render(string $html): string
    {
        if (! is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0775, true);
        }

        $fontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12, 'margin_right' => 12, 'margin_top' => 12, 'margin_bottom' => 14,
            'tempDir' => $this->tempDir,
            'fontDir' => array_merge($fontDirs, [$this->fontDir]),
            'fontdata' => $fontData + [
                self::FONT => ['R' => 'Mukta-Regular.ttf', 'B' => 'Mukta-Bold.ttf', 'useOTL' => 0xFF, 'useKerning' => true],
                // Map the web font names used by themes to Mukta so Devanagari (Hindi/Marathi)
                // shapes correctly in PDF. Mukta covers Marathi, English and the rupee sign.
                'Radio Canada Big' => ['R' => 'Mukta-Regular.ttf', 'B' => 'Mukta-Bold.ttf', 'useOTL' => 0xFF, 'useKerning' => true],
                'Red Hat Display' => ['R' => 'Mukta-Regular.ttf', 'B' => 'Mukta-Bold.ttf', 'useOTL' => 0xFF, 'useKerning' => true],
                'Red Hat Mono' => ['R' => 'Mukta-Regular.ttf', 'B' => 'Mukta-Bold.ttf', 'useOTL' => 0xFF, 'useKerning' => true],
            ],
            'default_font' => self::FONT,
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
