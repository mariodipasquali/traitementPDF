<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\Ghostscript;
use App\Services\Pdf\PdfCompressor;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PdfCompressorTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/pdf-compressor-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_writes_a_compressed_pdf_with_ghostscript(): void
    {
        $output = $this->directory.'/compressed.pdf';
        $ghostscript = new class('gs', 10) extends Ghostscript
        {
            public function run(array $arguments): void
            {
                foreach ($arguments as $argument) {
                    if (str_starts_with($argument, '-sOutputFile=')) {
                        file_put_contents(substr($argument, strlen('-sOutputFile=')), '%PDF-compressed');
                    }
                }
            }
        };
        $compressor = new PdfCompressor($ghostscript);

        $compressor->compress($this->directory.'/input.pdf', $output, 'ebook');

        $this->assertFileExists($output);
        $this->assertSame('%PDF-compressed', file_get_contents($output));
    }

    public function test_rejects_an_unknown_preset(): void
    {
        $compressor = new PdfCompressor(new class('gs', 10) extends Ghostscript
        {
            public function run(array $arguments): void {}
        });

        $this->expectException(InvalidArgumentException::class);

        $compressor->compress($this->directory.'/input.pdf', $this->directory.'/compressed.pdf', 'unknown');
    }
}
