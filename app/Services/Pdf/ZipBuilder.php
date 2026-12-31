<?php

namespace App\Services\Pdf;

use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class ZipBuilder
{
    /**
     * @param  list<string>  $files
     */
    public function create(array $files, string $outputPath): void
    {
        if ($files === []) {
            throw new InvalidArgumentException('Aucun fichier à archiver.');
        }

        $zip = new ZipArchive;
        $result = $zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($result !== true) {
            throw new RuntimeException('Impossible de créer l’archive ZIP.');
        }

        try {
            foreach ($files as $file) {
                if (! $zip->addFile($file, basename($file))) {
                    throw new RuntimeException('Impossible d’ajouter un fichier à l’archive ZIP.');
                }
            }
        } finally {
            $zip->close();
        }
    }
}
