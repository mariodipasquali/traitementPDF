<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PdfNormalizer
{
    public function __construct(private Ghostscript $ghostscript) {}

    public function normalize(string $inputPath): string
    {
        $outputPath = sys_get_temp_dir().'/traitement-pdf-'.bin2hex(random_bytes(8)).'.pdf';

        try {
            $this->ghostscript->run([
                '-sDEVICE=pdfwrite',
                '-dCompatibilityLevel=1.4',
                '-dNOPAUSE',
                '-dQUIET',
                '-dBATCH',
                '-sOutputFile='.$outputPath,
                $inputPath,
            ]);

            if (! is_file($outputPath) || filesize($outputPath) === 0) {
                throw new RuntimeException('Ghostscript n’a pas produit de document PDF normalisé.');
            }
        } catch (Throwable $exception) {
            $this->delete($outputPath);

            throw new InvalidArgumentException('Ce PDF ne peut pas être normalisé avec Ghostscript.', previous: $exception);
        }

        return $outputPath;
    }

    public function delete(string $path): void
    {
        if (is_file($path)) {
            unlink($path);
        }
    }
}
