<?php

namespace Tests\Unit\Services\Pdf;

use App\Services\Pdf\Ghostscript;
use App\Services\Pdf\PageRangeParser;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\PdfEditor;
use App\Services\Pdf\PdfNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;
use Tests\Fixtures\PdfFixture;

class PdfEditorTest extends TestCase
{
    private string $directory;

    private PdfEditor $editor;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/pdf-editor-'.bin2hex(random_bytes(4));
        mkdir($this->directory, 0700, true);
        $this->editor = new PdfEditor(new PdfDocument, new PageRangeParser, new PdfNormalizer(new Ghostscript('gs', 10)));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);
    }

    public function test_keeps_requested_pages_in_the_requested_order(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/edited.pdf';
        PdfFixture::createWithSizes($input, [[200, 300], [400, 300], [200, 400]]);

        $this->editor->edit($input, '3,1', 0, $output);

        [$width, $height] = $this->pageSize($output, 1);
        $this->assertEqualsWithDelta(200, $width, 0.01);
        $this->assertEqualsWithDelta(400, $height, 0.01);
        [$width, $height] = $this->pageSize($output, 2);
        $this->assertEqualsWithDelta(200, $width, 0.01);
        $this->assertEqualsWithDelta(300, $height, 0.01);
        $this->assertSame(2, (new PdfDocument)->pageCount($output));
    }

    public function test_applies_the_requested_rotation(): void
    {
        $input = $this->directory.'/input.pdf';
        $output = $this->directory.'/rotated.pdf';
        PdfFixture::create($input);

        $this->editor->edit($input, '1', 90, $output);

        $reader = new PdfReader(new PdfParser(StreamReader::createByFile($output)));
        $this->assertSame(90, $reader->getPage(1)->getRotation());
    }

    public function test_rejects_an_invalid_rotation(): void
    {
        $input = $this->directory.'/input.pdf';
        PdfFixture::create($input);

        $this->expectException(InvalidArgumentException::class);

        $this->editor->edit($input, '1', 45, $this->directory.'/edited.pdf');
    }

    /**
     * @return array{float, float}
     */
    private function pageSize(string $path, int $page): array
    {
        $reader = new PdfReader(new PdfParser(StreamReader::createByFile($path)));

        return $reader->getPage($page)->getWidthAndHeight();
    }
}
