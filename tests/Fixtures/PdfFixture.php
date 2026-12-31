<?php

namespace Tests\Fixtures;

use FPDF;

final class PdfFixture
{
    public static function content(int $pages = 1): string
    {
        $pdf = new FPDF('P', 'pt');
        $pdf->SetAutoPageBreak(false);

        for ($page = 1; $page <= $pages; $page++) {
            $pdf->AddPage('P', [200, 300]);
            $pdf->SetFont('Helvetica', '', 12);
            $pdf->Text(20, 20, 'Page '.$page);
        }

        return $pdf->Output('S');
    }

    public static function create(string $path, int $pages = 1): void
    {
        file_put_contents($path, self::content($pages));
    }

    /**
     * @param  list<array{int, int}>  $sizes
     */
    public static function createWithSizes(string $path, array $sizes): void
    {
        $pdf = new FPDF('P', 'pt');
        $pdf->SetAutoPageBreak(false);

        foreach ($sizes as $index => [$width, $height]) {
            $pdf->AddPage('P', [$width, $height]);
            $pdf->SetFont('Helvetica', '', 12);
            $pdf->Text(20, 20, 'Page '.($index + 1));
        }

        file_put_contents($path, $pdf->Output('S'));
    }
}
