<?php

namespace App\Services\Pdf;

use InvalidArgumentException;

class PageRangeParser
{
    /**
     * @return list<int>
     */
    public function parse(string $range, int $pageCount): array
    {
        if ($pageCount < 1) {
            throw new InvalidArgumentException('Le document ne contient aucune page.');
        }

        $pages = [];

        foreach (explode(',', $range) as $part) {
            $part = trim($part);

            if (! preg_match('/^(\d+)(?:-(\d+))?$/', $part, $matches)) {
                throw new InvalidArgumentException("Plage de pages invalide : {$part}.");
            }

            $start = (int) $matches[1];
            $end = isset($matches[2]) ? (int) $matches[2] : $start;

            if ($start < 1 || $end < $start || $end > $pageCount) {
                throw new InvalidArgumentException("Les pages doivent être comprises entre 1 et {$pageCount}.");
            }

            for ($page = $start; $page <= $end; $page++) {
                $pages[$page] = $page;
            }
        }

        if ($pages === []) {
            throw new InvalidArgumentException('Aucune page sélectionnée.');
        }

        return array_values($pages);
    }
}
