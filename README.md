# Package Laravel drive

[![Latest Version on Packagist](https://img.shields.io/packagist/v/frankl1n-dev/drive.svg?style=flat-square)](https://packagist.org/packages/frankl1n-dev/drive)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/frankl1n-dev/drive/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/frankl1n-dev/drive/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/frankl1n-dev/drive/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/frankl1n-dev/drive/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/frankl1n-dev/drive.svg?style=flat-square)](https://packagist.org/packages/frankl1n-dev/drive)

Gestionnaire de fichiers pour Laravel 12 et 13 (PHP 8.3+) : dossiers imbriqués, envoi, téléchargement et corbeille, rattachés à n'importe quel modèle Eloquent. Les fichiers sont stockés sur un disque Laravel (local, S3, etc.).

## Installation

You can install the package via composer:

```bash
composer require frankl1n-dev/drive
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="drive-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="drive-config"
```

`DRIVE_DISK` (par défaut `local`) choisit le disque et `DRIVE_PREFIX` (par défaut `drive`) le dossier de stockage. Utilisez un disque privé.

Si vos modèles ont des clés UUID ou ULID, appelez `Schema::morphUsingUuids()` ou `Schema::morphUsingUlids()` avant de lancer la migration.

## Usage

```php
use Frankl1nDev\Drive\Concerns\HasDrive;
use Frankl1nDev\Drive\Facades\Drive;

class User extends Authenticatable
{
    use HasDrive;
}

$drive = $user->drive(); // ou Drive::for($user)

$docs = $drive->createFolder('Documents');
$file = $drive->upload($request->file('document'), $docs);

$drive->folders();                  // dossiers à la racine
$drive->files($docs);               // fichiers d'un dossier
$drive->rename($file, 'cv.pdf');
$drive->move($file, null);          // null = racine
return $drive->download($file);

$drive->trash($docs);               // le dossier et son contenu
$drive->trashed();
$drive->restore($docs);
$drive->delete($docs);              // définitif, fichiers stockés compris
$drive->emptyTrash();
```

- Chaque opération vérifie que l'élément appartient au propriétaire, sinon `NotOwned` est levée. Toutes les exceptions du package héritent de `DriveException`.
- Un envoi ou une restauration dont le nom est pris reçoit un numéro (`photo (1).jpg`). Les autres opérations lèvent `NameAlreadyTaken`.
- Le package ne limite ni la taille ni le type des fichiers : validez la requête avant `upload()`.
- Passez par `$user->drive()` et non par `$file->delete()`, qui ne supprime pas le fichier stocké.
- Supprimer le propriétaire ne supprime pas ses fichiers.

## Développement avec Docker

```bash
docker compose up -d --build                 # http://localhost:8000
docker compose exec app composer test
docker compose exec app composer analyse
docker compose exec app composer format
docker compose down
```

Le premier démarrage installe les dépendances (suivre avec `docker compose logs -f`).
Pour changer de port : `APP_PORT=8001 docker compose up -d`.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [Franklin](https://github.com/frankl1n-dev)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
