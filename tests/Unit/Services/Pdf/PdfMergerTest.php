<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\Ghostscript;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\PdfMerger;
use App\Services\Pdf\PdfNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\PdfFixture;

class PdfMergerTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/pdf-merger-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_merges_all_pages_from_multiple_documents(): void
    {
        $first = $this->directory.'/first.pdf';
        $second = $this->directory.'/second.pdf';
        $output = $this->directory.'/merged.pdf';
        PdfFixture::create($first, 2);
        PdfFixture::create($second);

        $merger = new PdfMerger(new PdfDocument, new PdfNormalizer(new Ghostscript('gs', 10)));
        $merger->merge([$first, $second], $output);

        $this->assertFileExists($output);
        $this->assertSame(3, (new PdfDocument)->pageCount($output));
    }

    public function test_requires_at_least_two_documents(): void
    {
        $first = $this->directory.'/first.pdf';
        PdfFixture::create($first);

        $merger = new PdfMerger(new PdfDocument, new PdfNormalizer(new Ghostscript('gs', 10)));

        $this->expectException(InvalidArgumentException::class);

        $merger->merge([$first], $this->directory.'/merged.pdf');
    }
}
