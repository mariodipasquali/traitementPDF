<?php

namespace App\Http\Controllers;

use App\Services\Pdf\PdfCompressor;
use App\Services\Pdf\PdfConverter;
use App\Services\Pdf\PdfEditor;
use App\Services\Pdf\PdfMerger;
use App\Services\Pdf\PdfSplitter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfController
{
    public function index(): View
    {
        return view('pdf-index');
    }

    public function merge(Request $request, PdfMerger $merger): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:2', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'max:'.config('pdf.max_upload_size')],
        ]);

        try {
            $paths = array_map(
                fn (UploadedFile $file): string => $this->storeUploadedFile($file)['absolute'],
                $validated['files'],
            );
            $output = $this->outputPath('pdf');
            $merger->merge($paths, $this->disk()->path($output));

            return $this->download($output, 'fusion.pdf');
        } catch (InvalidArgumentException|CrossReferenceException $exception) {
            return $this->error($exception);
        }
    }

    public function split(Request $request, PdfSplitter $splitter): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config('pdf.max_upload_size')],
            'mode' => ['required', 'in:extract,each_page'],
            'pages' => [
                'required_if:mode,extract',
                'nullable',
                'string',
                'regex:/^\d+(-\d+)?(,\d+(-\d+)?)*$/',
            ],
        ]);

        try {
            $input = $this->storeUploadedFile($validated['file'])['absolute'];
            $extension = $validated['mode'] === 'extract' ? 'pdf' : 'zip';
            $output = $this->outputPath($extension);
            $splitter->split($input, $validated['mode'], $validated['pages'] ?? null, $this->disk()->path($output));

            return $this->download($output, $validated['mode'] === 'extract' ? 'pages-extraites.pdf' : 'pages-separees.zip');
        } catch (InvalidArgumentException|CrossReferenceException $exception) {
            return $this->error($exception);
        }
    }

    public function compress(Request $request, PdfCompressor $compressor): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config('pdf.max_upload_size')],
            'preset' => ['required', 'in:'.implode(',', PdfCompressor::PRESETS)],
        ]);

        $input = $this->storeUploadedFile($validated['file'])['absolute'];
        $output = $this->outputPath('pdf');
        $compressor->compress($input, $this->disk()->path($output), $validated['preset']);

        return $this->download($output, 'document-compresse.pdf');
    }

    public function pdfToImages(Request $request, PdfConverter $converter): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config('pdf.max_upload_size')],
            'dpi' => ['required', 'in:72,150,300'],
        ]);

        $input = $this->storeUploadedFile($validated['file'])['absolute'];
        $output = $this->outputPath('zip');
        $converter->pdfToImagesToZip($input, $this->disk()->path($output), (int) $validated['dpi']);

        return $this->download($output, 'pages-en-images.zip');
    }

    public function imagesToPdf(Request $request, PdfConverter $converter): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.config('pdf.max_upload_size')],
        ]);

        $paths = array_map(
            fn (UploadedFile $image): string => $this->storeUploadedFile($image)['absolute'],
            $validated['images'],
        );
        $output = $this->outputPath('pdf');
        $converter->imagesToPdf($paths, $this->disk()->path($output));

        return $this->download($output, 'images-en-pdf.pdf');
    }

    public function modify(Request $request, PdfEditor $editor): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.config('pdf.max_upload_size')],
            'pages' => ['required', 'string', 'regex:/^\d+(-\d+)?(,\d+(-\d+)?)*$/'],
            'rotation' => ['nullable', 'in:0,90,180,270'],
        ]);

        try {
            $input = $this->storeUploadedFile($validated['file'])['absolute'];
            $output = $this->outputPath('pdf');
            $editor->edit($input, $validated['pages'], (int) ($validated['rotation'] ?? 0), $this->disk()->path($output));

            return $this->download($output, 'document-modifie.pdf');
        } catch (InvalidArgumentException|CrossReferenceException $exception) {
            return $this->error($exception);
        }
    }

    /**
     * @return array{relative: string, absolute: string}
     */
    private function storeUploadedFile(UploadedFile $file): array
    {
        $relative = $file->store('pdf/uploads', $this->diskName());

        return ['relative' => $relative, 'absolute' => $this->disk()->path($relative)];
    }

    private function outputPath(string $extension): string
    {
        $directory = 'pdf/outputs';
        $this->disk()->makeDirectory($directory);

        return $directory.'/'.Str::uuid().'.'.$extension;
    }

    private function download(string $path, string $name): BinaryFileResponse
    {
        return response()->download($this->disk()->path($path), $name)->deleteFileAfterSend();
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk($this->diskName());
    }

    private function diskName(): string
    {
        return config('pdf.disk', 'local');
    }

    private function error(InvalidArgumentException|CrossReferenceException $exception): RedirectResponse
    {
        $message = $exception instanceof CrossReferenceException
            ? 'Ce PDF ne peut pas être lu. Essayez de le recompresser ou de le convertir.'
            : $exception->getMessage();

        return back()->withErrors(['pdf' => $message])->withInput();
    }
}
