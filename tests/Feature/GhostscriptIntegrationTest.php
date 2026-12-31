<?php

namespace Tests\Feature;

use App\Services\Pdf\Ghostscript;
use App\Services\Pdf\PdfCompressor;
use App\Services\Pdf\PdfConverter;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\ZipBuilder;
use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use Tests\Fixtures\PdfFixture;
use Tests\TestCase;
use ZipArchive;

#[RequiresEnvironmentVariable('PDF_TEST_GHOSTSCRIPT_BINARY')]
class GhostscriptIntegrationTest extends TestCase
{
    private string $binary;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->binary = getenv('PDF_TEST_GHOSTSCRIPT_BINARY');
        $this->directory = sys_get_temp_dir().'/pdf-ghostscript-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        if (! isset($this->directory)) {
            return;
        }

        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_compresses_a_pdf_with_real_ghostscript(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/compressed.pdf';
        PdfFixture::create($input, 2);
        $compressor = new PdfCompressor(new Ghostscript($this->binary, 60));

        $compressor->compress($input, $output, 'ebook');

        $this->assertSame(2, (new PdfDocument)->pageCount($output));
    }

    public function test_converts_pdf_pages_to_images_with_real_ghostscript(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/images.zip';
        PdfFixture::create($input, 2);
        $converter = new PdfConverter(new Ghostscript($this->binary, 60), new ZipBuilder);

        $converter->pdfToImagesToZip($input, $output, 72);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($output));
        $this->assertSame(2, $zip->numFiles);
        $zip->close();
    }
}
