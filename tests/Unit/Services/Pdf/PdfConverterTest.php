<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\Ghostscript;
use App\Services\Pdf\PdfConverter;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\ZipBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class PdfConverterTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/pdf-converter-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_creates_one_pdf_page_per_image(): void
    {
        $first = $this->directory.'/first.png';
        $second = $this->directory.'/second.png';
        $output = $this->directory.'/images.pdf';
        $this->createImage($first, 100, 200);
        $this->createImage($second, 300, 100);
        $converter = new PdfConverter($this->ghostscript(), new ZipBuilder);

        $converter->imagesToPdf([$first, $second], $output);

        $this->assertSame(2, (new PdfDocument)->pageCount($output));
    }

    public function test_converts_pdf_pages_to_a_zip_of_images(): void
    {
        $output = $this->directory.'/images.zip';
        $ghostscript = new class('gs', 10) extends Ghostscript
        {
            public function run(array $arguments): void
            {
                foreach ($arguments as $argument) {
                    if (str_starts_with($argument, '-sOutputFile=')) {
                        $pattern = substr($argument, strlen('-sOutputFile='));

                        for ($page = 1; $page <= 2; $page++) {
                            file_put_contents(sprintf($pattern, $page), 'png');
                        }
                    }
                }
            }
        };
        $converter = new PdfConverter($ghostscript, new ZipBuilder);

        $converter->pdfToImagesToZip($this->directory.'/input.pdf', $output, 150);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($output));
        $this->assertSame(2, $zip->numFiles);
        $zip->close();
    }

    public function test_rejects_an_invalid_resolution(): void
    {
        $converter = new PdfConverter($this->ghostscript(), new ZipBuilder);

        $this->expectException(InvalidArgumentException::class);

        $converter->pdfToImages($this->directory.'/input.pdf', $this->directory, 96);
    }

    private function ghostscript(): Ghostscript
    {
        return new class('gs', 10) extends Ghostscript
        {
            public function run(array $arguments): void {}
        };
    }

    private function createImage(string $path, int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagepng($image, $path);
        imagedestroy($image);
    }
}
