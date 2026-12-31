<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-slate-100">
<main class="mx-auto max-w-6xl px-6 py-12">
    <header class="mb-10">
        <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-cyan-400">Traitement PDF local</p>
        <h1 class="text-4xl font-bold">TraitementPDF</h1>
        <p class="mt-3 max-w-2xl text-slate-300">Fusionnez, divisez, compressez, convertissez et modifiez vos documents PDF directement sur votre serveur.</p>
    </header>

    @if ($errors->any())
        <div class="mb-8 rounded-lg border border-red-400/40 bg-red-950/40 p-4 text-red-100" role="alert">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-xl border border-slate-700 bg-slate-900 p-6">
            <h2 class="text-xl font-semibold">Fusionner des PDF</h2>
            <p class="mt-2 text-sm text-slate-400">Combinez au moins deux documents dans l’ordre de sélection.</p>
            <form method="POST" action="{{ route('pdf.merge') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <label class="block text-sm font-medium">Fichiers PDF
                    <input type="file" name="files[]" accept="application/pdf" multiple required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                </label>
                <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Fusionner</button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-700 bg-slate-900 p-6">
            <h2 class="text-xl font-semibold">Diviser un PDF</h2>
            <p class="mt-2 text-sm text-slate-400">Extrayez des pages ou séparez chaque page dans une archive ZIP.</p>
            <form method="POST" action="{{ route('pdf.split') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <label class="block text-sm font-medium">Fichier PDF
                    <input type="file" name="file" accept="application/pdf" required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                </label>
                <label class="block text-sm font-medium">Mode
                    <select name="mode" class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                        <option value="extract">Extraire des pages</option>
                        <option value="each_page">Une page par PDF</option>
                    </select>
                </label>
                <label class="block text-sm font-medium">Pages à extraire
                    <input type="text" name="pages" value="{{ old('pages') }}" placeholder="1-3,5" class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    <span class="mt-1 block text-xs text-slate-400">Requis en mode extraction, par exemple 1-3,5.</span>
                </label>
                <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Diviser</button>
            </form>
        </section>

        <section class="rounded-xl border border-slate-700 bg-slate-900 p-6">
            <h2 class="text-xl font-semibold">Compression et modification</h2>
            <p class="mt-2 text-sm text-slate-400">Choisissez une qualité de compression ou modifiez l’ordre et la rotation des pages.</p>
            <div class="mt-5 space-y-6">
                <form method="POST" action="{{ route('pdf.compress') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <h3 class="font-medium">Compresser</h3>
                    <label class="block text-sm font-medium">Fichier PDF
                        <input type="file" name="file" accept="application/pdf" required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    </label>
                    <label class="block text-sm font-medium">Qualité
                        <select name="preset" class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                            <option value="screen">Écran</option>
                            <option value="ebook" selected>Livre numérique</option>
                            <option value="printer">Impression</option>
                            <option value="prepress">Prépression</option>
                        </select>
                    </label>
                    <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Compresser</button>
                </form>

                <form method="POST" action="{{ route('pdf.modify') }}" enctype="multipart/form-data" class="space-y-4 border-t border-slate-700 pt-5">
                    @csrf
                    <h3 class="font-medium">Modifier</h3>
                    <label class="block text-sm font-medium">Fichier PDF
                        <input type="file" name="file" accept="application/pdf" required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    </label>
                    <label class="block text-sm font-medium">Pages à conserver et leur ordre
                        <input type="text" name="pages" value="{{ old('pages') }}" placeholder="3,1-2" required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    </label>
                    <label class="block text-sm font-medium">Rotation
                        <select name="rotation" class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                            <option value="0">Aucune</option>
                            <option value="90">90°</option>
                            <option value="180">180°</option>
                            <option value="270">270°</option>
                        </select>
                    </label>
                    <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Modifier</button>
                </form>
            </div>
        </section>

        <section class="rounded-xl border border-slate-700 bg-slate-900 p-6">
            <h2 class="text-xl font-semibold">Conversion</h2>
            <p class="mt-2 text-sm text-slate-400">Convertissez des pages PDF en images PNG ou des images en document PDF.</p>
            <div class="mt-5 space-y-6">
                <form method="POST" action="{{ route('pdf.convert.pdf-to-images') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <h3 class="font-medium">PDF vers images</h3>
                    <label class="block text-sm font-medium">Fichier PDF
                        <input type="file" name="file" accept="application/pdf" required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    </label>
                    <label class="block text-sm font-medium">Résolution
                        <select name="dpi" class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                            <option value="72">72 DPI</option>
                            <option value="150" selected>150 DPI</option>
                            <option value="300">300 DPI</option>
                        </select>
                    </label>
                    <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Convertir en ZIP</button>
                </form>

                <form method="POST" action="{{ route('pdf.convert.images-to-pdf') }}" enctype="multipart/form-data" class="space-y-4 border-t border-slate-700 pt-5">
                    @csrf
                    <h3 class="font-medium">Images vers PDF</h3>
                    <label class="block text-sm font-medium">Images JPEG ou PNG
                        <input type="file" name="images[]" accept="image/jpeg,image/png" multiple required class="mt-2 block w-full rounded-lg border border-slate-600 bg-slate-800 p-2 text-sm">
                    </label>
                    <button type="submit" class="rounded-lg bg-cyan-500 px-4 py-2 font-semibold text-slate-950 hover:bg-cyan-400">Créer le PDF</button>
                </form>
            </div>
        </section>
    </div>

    <footer class="mt-10 text-sm text-slate-500">
        <p>Fichiers limités à 50 Mo. La compression et la conversion PDF vers images nécessite Ghostscript sur le serveur.</p>
    </footer>
</main>
</body>
</html>
