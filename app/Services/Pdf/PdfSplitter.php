<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use RuntimeException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;

class PdfSplitter
{
    public function __construct(
        private PdfDocument $documents,
        private PageRangeParser $parser,
        private ZipBuilder $zip,
        private PdfNormalizer $normalizer,
    ) {}

    public function split(string $inputPath, string $mode, ?string $pages, string $outputPath): string
    {
        try {
            return $this->doSplit($inputPath, $mode, $pages, $outputPath);
        } catch (CrossReferenceException $exception) {
            if ($exception->getCode() !== CrossReferenceException::COMPRESSED_XREF) {
                throw $exception;
            }

            $normalizedPath = $this->normalizer->normalize($inputPath);

            try {
                return $this->doSplit($normalizedPath, $mode, $pages, $outputPath);
            } finally {
                $this->normalizer->delete($normalizedPath);
            }
        }
    }

    private function doSplit(string $inputPath, string $mode, ?string $pages, string $outputPath): string
    {
        $pageCount = $this->documents->pageCount($inputPath);

        return match ($mode) {
            'extract' => $this->extract($inputPath, $pages, $outputPath, $pageCount),
            'each_page' => $this->splitEveryPage($inputPath, $outputPath, $pageCount),
            default => throw new InvalidArgumentException('Mode de division invalide.'),
        };
    }

    private function extract(string $inputPath, ?string $pages, string $outputPath, int $pageCount): string
    {
        if ($pages === null) {
            throw new InvalidArgumentException('Indiquez les pages à extraire.');
        }

        $pageNumbers = $this->parser->parse($pages, $pageCount);
        $this->writePages($inputPath, $pageNumbers, $outputPath);

        return $outputPath;
    }

    private function splitEveryPage(string $inputPath, string $outputPath, int $pageCount): string
    {
        $directory = $this->temporaryDirectory();

        try {
            $files = [];

            for ($page = 1; $page <= $pageCount; $page++) {
                $file = $directory.'/page-'.str_pad((string) $page, 3, '0', STR_PAD_LEFT).'.pdf';
                $this->writePages($inputPath, [$page], $file);
                $files[] = $file;
            }

            $this->zip->create($files, $outputPath);
        } finally {
            $this->removeDirectory($directory);
        }

        return $outputPath;
    }

    /**
     * @param  list<int>  $pageNumbers
     */
    private function writePages(string $inputPath, array $pageNumbers, string $outputPath): void
    {
        $pages = array_map(
            fn (int $page): array => ['path' => $inputPath, 'page' => $page],
            $pageNumbers,
        );

        $this->documents->write($pages, $outputPath);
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
