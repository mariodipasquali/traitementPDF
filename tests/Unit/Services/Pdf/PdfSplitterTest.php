<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\PageRangeParser;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\PdfSplitter;
use App\Services\Pdf\ZipBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\PdfFixture;
use ZipArchive;

class PdfSplitterTest extends TestCase
{
    private string $directory;

    private PdfSplitter $splitter;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/pdf-splitter-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
        $this->splitter = new PdfSplitter(new PdfDocument, new PageRangeParser, new ZipBuilder);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_extracts_only_the_requested_pages(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/extracted.pdf';
        PdfFixture::create($input, 3);

        $this->splitter->split($input, 'extract', '1,3', $output);

        $this->assertSame(2, (new PdfDocument)->pageCount($output));
    }

    public function test_splits_every_page_into_a_zip_archive(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/pages.zip';
        PdfFixture::create($input, 3);

        $this->splitter->split($input, 'each_page', null, $output);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($output));
        $this->assertSame(3, $zip->numFiles);
        $zip->close();
    }

    public function test_rejects_pages_outside_the_document(): void
    {
        $input = $this->directory.'/input.pdf';
        PdfFixture::create($input, 2);

        $this->expectException(InvalidArgumentException::class);

        $this->splitter->split($input, 'extract', '3', $this->directory.'/extracted.pdf');
    }
}
