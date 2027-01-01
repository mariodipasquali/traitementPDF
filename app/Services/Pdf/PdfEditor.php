<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;

class PdfEditor
{
    public function __construct(
        private PdfDocument $documents,
        private PageRangeParser $parser,
        private PdfNormalizer $normalizer,
    ) {}

    public function edit(string $inputPath, string $pages, int $rotation, string $outputPath): void
    {
        try {
            $this->doEdit($inputPath, $pages, $rotation, $outputPath);
        } catch (CrossReferenceException $exception) {
            if ($exception->getCode() !== CrossReferenceException::COMPRESSED_XREF) {
                throw $exception;
            }

            $normalizedPath = $this->normalizer->normalize($inputPath);

            try {
                $this->doEdit($normalizedPath, $pages, $rotation, $outputPath);
            } finally {
                $this->normalizer->delete($normalizedPath);
            }
        }
    }

    private function doEdit(string $inputPath, string $pages, int $rotation, string $outputPath): void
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
