<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use setasign\Fpdi\Fpdi;

class PdfDocument
{
    public function pageCount(string $path): int
    {
        $pdf = new Fpdi('P', 'pt');

        try {
            return $pdf->setSourceFile($path);
        } finally {
            $pdf->cleanUp(true);
        }
    }

    /**
     * @param  list<array{path: string, page: int, rotation?: int}>  $pages
     */
    public function write(array $pages, string $outputPath): void
    {
        if ($pages === []) {
            throw new InvalidArgumentException('Aucune page à écrire.');
        }

        $pdf = new Fpdi('P', 'pt');
        $pdf->SetAutoPageBreak(false);

        foreach ($pages as $page) {
            $pdf->setSourceFile($page['path']);
            $template = $pdf->importPage($page['page']);
            $size = $pdf->getTemplateSize($template);
            $rotation = $page['rotation'] ?? 0;

            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']], $rotation);
            $pdf->useTemplate($template, 0, 0, $size['width'], $size['height']);
        }

        $pdf->Output('F', $outputPath);
    }
}
