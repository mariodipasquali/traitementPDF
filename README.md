# TraitementPDF

Application web Laravel pour traiter des fichiers PDF sur votre propre serveur.

## Fonctions

- Fusion de plusieurs PDF
- Extraction de pages ou division en un PDF par page
- Compression avec les préréglages Ghostscript
- Conversion PDF vers images PNG ou images JPEG/PNG vers PDF
- Réordonnancement, suppression et rotation des pages

Les fichiers sont stockés sur le disque privé Laravel et supprimés après le téléchargement du résultat.

## Prérequis

- PHP 8.3 ou supérieur avec les extensions `mbstring`, `xml`, `zip`, `gd` et `curl`
- Composer et Node.js
- Ghostscript pour la compression et la conversion PDF vers images

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate --force
php artisan serve
```

## Configuration

Les valeurs suivantes sont disponibles dans `.env` :

```dotenv
PDF_DISK=local
GHOSTSCRIPT_BINARY=gs
GHOSTSCRIPT_TIMEOUT=120
```

`GHOSTSCRIPT_BINARY` peut contenir le chemin complet du binaire Ghostscript si `gs` n’est pas dans le `PATH`.

## Tests

```bash
php artisan test
```

Pour exécuter aussi les tests d’intégration avec un Ghostscript réel :

```bash
PDF_TEST_GHOSTSCRIPT_BINARY=/usr/bin/gs php artisan test --filter=GhostscriptIntegrationTest
```

## Déploiement

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
php artisan migrate --force
```

La compression et la conversion PDF vers images nécessitent Ghostscript installé sur le serveur.
