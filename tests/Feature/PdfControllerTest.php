<?php

namespace Tests\Feature;

use App\Services\Pdf\Ghostscript;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\PdfFixture;
use Tests\TestCase;

class PdfControllerTest extends TestCase
{
    public function test_merge_requires_at_least_two_files(): void
    {
        $this->from('/')
            ->post('/pdf/merge', [])
            ->assertRedirect('/')
            ->assertSessionHasErrors('files');
    }

    public function test_merge_downloads_a_combined_pdf(): void
    {
        Storage::fake('local');
        $first = UploadedFile::fake()->createWithContent('first.pdf', PdfFixture::content(2));
        $second = UploadedFile::fake()->createWithContent('second.pdf', PdfFixture::content());

        $this->post('/pdf/merge', ['files' => [$first, $second]])
            ->assertOk()
            ->assertDownload('fusion.pdf');
    }

    public function test_split_downloads_requested_pages(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content(3));

        $this->post('/pdf/split', ['file' => $file, 'mode' => 'extract', 'pages' => '1,3'])
            ->assertOk()
            ->assertDownload('pages-extraites.pdf');
    }

    public function test_split_downloads_each_page_as_a_zip_archive(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content(2));

        $this->post('/pdf/split', ['file' => $file, 'mode' => 'each_page'])
            ->assertOk()
            ->assertDownload('pages-separees.zip');
    }

    public function test_split_rejects_pages_outside_the_document(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content(2));

        $this->from('/')
            ->post('/pdf/split', ['file' => $file, 'mode' => 'extract', 'pages' => '3'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('pdf');
    }

    public function test_compress_downloads_a_compressed_pdf(): void
    {
        Storage::fake('local');
        $this->app->instance(Ghostscript::class, new class('gs', 10) extends Ghostscript
        {
            public function run(array $arguments): void
            {
                foreach ($arguments as $argument) {
                    if (str_starts_with($argument, '-sOutputFile=')) {
                        file_put_contents(substr($argument, strlen('-sOutputFile=')), PdfFixture::content());
                    }
                }
            }
        });
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content());

        $this->post('/pdf/compress', ['file' => $file, 'preset' => 'ebook'])
            ->assertOk()
            ->assertDownload('document-compresse.pdf');
    }

    public function test_pdf_to_images_downloads_a_zip_archive(): void
    {
        Storage::fake('local');
        $this->app->instance(Ghostscript::class, new class('gs', 10) extends Ghostscript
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
        });
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content(2));

        $this->post('/pdf/convert/pdf-to-images', ['file' => $file, 'dpi' => '150'])
            ->assertOk()
            ->assertDownload('pages-en-images.zip');
    }

    public function test_images_to_pdf_downloads_a_pdf(): void
    {
        Storage::fake('local');
        $image = UploadedFile::fake()->image('image.png', 100, 200);

        $this->post('/pdf/convert/images-to-pdf', ['images' => [$image]])
            ->assertOk()
            ->assertDownload('images-en-pdf.pdf');
    }

    public function test_images_to_pdf_requires_images(): void
    {
        $this->from('/')
            ->post('/pdf/convert/images-to-pdf', [])
            ->assertRedirect('/')
            ->assertSessionHasErrors('images');
    }

    public function test_modify_downloads_an_edited_pdf(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content());

        $this->post('/pdf/modify', ['file' => $file, 'pages' => '1', 'rotation' => '90'])
            ->assertOk()
            ->assertDownload('document-modifie.pdf');
    }

    public function test_modify_rejects_an_invalid_rotation(): void
    {
        $file = UploadedFile::fake()->createWithContent('input.pdf', PdfFixture::content());

        $this->from('/')
            ->post('/pdf/modify', ['file' => $file, 'pages' => '1', 'rotation' => '45'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('rotation');
    }
}
