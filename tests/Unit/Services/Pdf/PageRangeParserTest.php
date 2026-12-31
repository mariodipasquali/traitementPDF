<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\PageRangeParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PageRangeParserTest extends TestCase
{
    public function test_expands_ranges_and_preserves_order(): void
    {
        $parser = new PageRangeParser;

        $pages = $parser->parse('3,1-2,2', 3);

        $this->assertSame([3, 1, 2], $pages);
    }

    public function test_rejects_pages_outside_the_document(): void
    {
        $parser = new PageRangeParser;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Les pages doivent être comprises entre 1 et 3.');

        $parser->parse('4', 3);
    }

    public function test_rejects_an_incomplete_range(): void
    {
        $parser = new PageRangeParser;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Plage de pages invalide : 1-.');

        $parser->parse('1-', 3);
    }
}
