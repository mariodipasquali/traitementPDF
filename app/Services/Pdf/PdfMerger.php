<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;

class PdfMerger
{
    public function __construct(
        private PdfDocument $documents,
        private PdfNormalizer $normalizer,
    ) {}

    /**
     * @param  list<string>  $paths
     */
    public function merge(array $paths, string $outputPath): void
    {
        if (count($paths) < 2) {
            throw new InvalidArgumentException('Sélectionnez au moins deux documents PDF.');
        }

        try {
            $this->doMerge($paths, $outputPath);
        } catch (CrossReferenceException $exception) {
            if ($exception->getCode() !== CrossReferenceException::COMPRESSED_XREF) {
                throw $exception;
            }

            $normalizedPaths = [];

            try {
                foreach ($paths as $path) {
                    $normalizedPaths[] = $this->normalizer->normalize($path);
                }

                $this->doMerge($normalizedPaths, $outputPath);
            } finally {
                foreach ($normalizedPaths as $path) {
                    $this->normalizer->delete($path);
                }
            }
        }
    }

    /**
     * @param  list<string>  $paths
     */
    private function doMerge(array $paths, string $outputPath): void
    {
        $pages = [];

        foreach ($paths as $path) {
            $pageCount = $this->documents->pageCount($path);

            for ($page = 1; $page <= $pageCount; $page++) {
                $pages[] = ['path' => $path, 'page' => $page];
            }
        }

        $this->documents->write($pages, $outputPath);
    }
}
