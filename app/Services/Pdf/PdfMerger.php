<?php

namespace App\Services\Pdf;

use InvalidArgumentException;

class PdfMerger
{
    public function __construct(private PdfDocument $documents) {}

    /**
     * @param  list<string>  $paths
     */
    public function merge(array $paths, string $outputPath): void
    {
        if (count($paths) < 2) {
            throw new InvalidArgumentException('Sélectionnez au moins deux documents PDF.');
        }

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
