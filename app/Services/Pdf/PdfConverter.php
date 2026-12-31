<?php

namespace App\Services\Pdf;

use FPDF;
use InvalidArgumentException;
use RuntimeException;

class PdfConverter
{
    public function __construct(
        private Ghostscript $ghostscript,
        private ZipBuilder $zip,
    ) {}

    /**
     * @return list<string>
     */
    public function pdfToImages(string $inputPath, string $outputDirectory, int $dpi): array
    {
        if (! in_array($dpi, [72, 150, 300], true)) {
            throw new InvalidArgumentException('Résolution d’image invalide.');
        }

        if (! is_dir($outputDirectory) && ! mkdir($outputDirectory, 0700, true) && ! is_dir($outputDirectory)) {
            throw new RuntimeException('Impossible de créer le dossier de conversion.');
        }

        $prefix = $outputDirectory.'/page';

        $this->ghostscript->run([
            '-sDEVICE=png16m',
            '-r'.$dpi,
            '-dNOPAUSE',
            '-dQUIET',
            '-dBATCH',
            '-sOutputFile='.$prefix.'-%03d.png',
            $inputPath,
        ]);

        $files = glob($prefix.'-*.png') ?: [];
        sort($files);

        if ($files === []) {
            throw new RuntimeException('Ghostscript n’a pas produit d’images.');
        }

        return $files;
    }

    public function pdfToImagesToZip(string $inputPath, string $outputPath, int $dpi): string
    {
        $directory = $this->temporaryDirectory();

        try {
            $files = $this->pdfToImages($inputPath, $directory, $dpi);
            $this->zip->create($files, $outputPath);
        } finally {
            $this->removeDirectory($directory);
        }

        return $outputPath;
    }

    /**
     * @param  list<string>  $paths
     */
    public function imagesToPdf(array $paths, string $outputPath): void
    {
        if ($paths === []) {
            throw new InvalidArgumentException('Sélectionnez au moins une image.');
        }

        $pdf = new FPDF('P', 'pt');
        $pdf->SetAutoPageBreak(false);

        foreach ($paths as $path) {
            $info = @getimagesize($path);

            if ($info === false) {
                throw new InvalidArgumentException('Image invalide : '.basename($path));
            }

            [$width, $height] = $info;
            $orientation = $width > $height ? 'L' : 'P';
            $size = $width > $height ? [$height, $width] : [$width, $height];

            $pdf->AddPage($orientation, $size);
            $pdf->Image($path, 0, 0, $width, $height);
        }

        $pdf->Output('F', $outputPath);
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir().'/traitement-pdf-'.bin2hex(random_bytes(8));

        if (! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le dossier temporaire.');
        }

        return $directory;
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.'/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
}
