<?php

namespace App\Services\Pdf;

use InvalidArgumentException;

class PdfEditor
{
    public function __construct(
        private PdfDocument $documents,
        private PageRangeParser $parser,
    ) {}

    public function edit(string $inputPath, string $pages, int $rotation, string $outputPath): void
    {
        if (! in_array($rotation, [0, 90, 180, 270], true)) {
            throw new InvalidArgumentException('Rotation invalide.');
        }

        $pageCount = $this->documents->pageCount($inputPath);
        $pageNumbers = $this->parser->parse($pages, $pageCount);
        $pagesToWrite = array_map(
            fn (int $page): array => ['path' => $inputPath, 'page' => $page, 'rotation' => $rotation],
            $pageNumbers,
        );

        $this->documents->write($pagesToWrite, $outputPath);
    }
}
