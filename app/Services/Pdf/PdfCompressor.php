<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use RuntimeException;

class PdfCompressor
{
    public const PRESETS = ['screen', 'ebook', 'printer', 'prepress'];

    public function __construct(private Ghostscript $ghostscript) {}

    public function compress(string $inputPath, string $outputPath, string $preset): void
    {
        if (! in_array($preset, self::PRESETS, true)) {
            throw new InvalidArgumentException('Préréglage de compression invalide.');
        }

        $this->ghostscript->run([
            '-sDEVICE=pdfwrite',
            '-dCompatibilityLevel=1.4',
            '-dPDFSETTINGS=/'.$preset,
            '-dNOPAUSE',
            '-dQUIET',
            '-dBATCH',
            '-sOutputFile='.$outputPath,
            $inputPath,
        ]);

        if (! is_file($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException('Ghostscript n’a pas produit de document PDF.');
        }
    }
}
