# Archives — `oihana\files\archive`

Le namespace `oihana\files\archive` rassemble deux boîtes à outils symétriques de fonctions standalone :

- **`oihana\files\archive\tar`** — archives **tar** (avec ou sans compression `gzip` / `bzip2`), construites **et extraites** par le **GNU tar** du système quand il y en a un, et par **`PharData`** (`ext-phar`) sinon. Voir [comment une archive tar est construite, et extraite](tar-engine.md).
- **`oihana\files\archive\zip`** — archives **zip**, basées sur **`ZipArchive`** (`ext-zip`), sauf [`ZipStream`](zip.md#zipstream), qui l'écrit elle-même au fil de l'eau.

Une fonction ne dépend d'aucun des deux : [`isOpaqueArchive`](#isopaquearchive) dit si une archive reçue peut échapper à un antivirus.

Les deux APIs sont volontairement **parallèles** : `zip`/`unzip` reflètent `tar`/`untar`, `zipDirectory` reflète `tarDirectory`, etc.

## Catalogue

| Catégorie | tar (GNU tar, sinon `PharData`) | zip (`ZipArchive`) |
|---|---|---|
| **Création** | [`tar`](tar.md#tar), [`tarDirectory`](tar.md#tardirectory), [`tarBinary`](tar-engine.md) | [`zip`](zip.md#zip), [`zipDirectory`](zip.md#zipdirectory), [`ZipStream`](zip.md#zipstream) |
| **Extraction** | [`untar`](untar.md#untar) | [`unzip`](unzip.md#unzip) |
| **Inspection** | [`tarFileInfo`](tar.md#tarfileinfo), [`tarIsCompressed`](tar.md#tariscompressed), [`tarExcludesPath`](tar.md#tarexcludespath) | [`zipFileInfo`](zip.md#zipfileinfo) |
| **Copie** | [`tarCopyScript`, `tarCopyOutcome`, `tarCopyMovedLine`](tar.md#copier-un-dossier-par-deux-tar) | — |
| **Validation** | [`assertTar`](untar.md#asserttar), [`hasTarExtension`](untar.md#hastarextension), [`hasTarMimeType`](untar.md#hastarmimetype), [`validateTarStructure`](untar.md#validatetarstructure) | [`assertZip`](unzip.md#assertzip), [`hasZipExtension`](unzip.md#haszipextension), [`hasZipMimeType`](unzip.md#haszipmimetype), [`validateZipStructure`](unzip.md#validatezipstructure) |

> ℹ️ Pas de `zipIsCompressed` : un zip est un conteneur dont la compression se décide **par entrée** (DEFLATE ou STORE), la notion globale « compressé ou non » n'a pas de sens.

## Formats supportés

| Format       | Extensions reconnues          | Compression       | Backend |
|--------------|-------------------------------|-------------------|---------|
| **tar**      | `.tar`                        | aucune            | GNU tar, sinon `PharData` |
| **tar.gz**   | `.tar.gz`, `.tgz`             | gzip (`ext-zlib`) | GNU tar, sinon `PharData` |
| **tar.bz2**  | `.tar.bz2`, `.tbz2`           | bzip2 (`ext-bz2`) | GNU tar, sinon `PharData` |
| **tar.xz**   | `.tar.xz`, `.txz`             | xz (programme `xz`) | **GNU tar seulement** |
| **tar.zst**  | `.tar.zst`                    | zstd (programme `zstd`) | **GNU tar seulement** |
| **zip**      | `.zip`                        | DEFLATE ou STORE (par entrée) | `ZipArchive` (`ext-zip`) |

L'énumération [`CompressionType`](../enums.md#compressiontype) liste les valeurs canoniques. `xz` et `zstd` n'existent que par le `tar` du système : `PharData` compresse par les extensions PHP, et PHP n'en a pour aucun des deux. Une archive `.tar.zst` écrite sur un serveur est donc **illisible** sur une machine sans GNU tar, et `untar` le dit au lieu de laisser `Phar` parler d'un format que personne n'a mentionné.

## `isOpaqueArchive`

```php
isOpaqueArchive( string $file , int $maxLevels = 5 , int $maxEntries = 10_000 , int $maxBytes = 100 * 1024 ** 2 ) : bool
```

Dit si un fichier est une archive qu'un autre programme peut **laisser de côté sans prévenir**, ou s'il en contient une.

**À quoi elle sert.** Un antivirus déclare sain ce qu'il n'a pas su ouvrir. ClamAV, par exemple, ne signale rien devant
un zip compressé par une méthode qu'il ne connaît pas. Avant de croire sa réponse, il faut savoir s'il a pu tout lire.

```php
use function oihana\files\archive\isOpaqueArchive;

isOpaqueArchive( '/uploads/plans.zip'  ) ; // false — faite par un outil courant
isOpaqueArchive( '/uploads/lzma.zip'   ) ; // true
isOpaqueArchive( '/uploads/report.pdf' ) ; // false — ce n'est pas une archive
```

La réponse est `true` pour :

- un zip dont un fichier n'est ni compressé par DEFLATE, ni rangé tel quel : LZMA, PPMd, Deflate64… ;
- un zip qui ne s'ouvre pas, ou dont les deux listes de fichiers se contredisent ;
- un zip dont un fichier demande un mot de passe, ou ne peut pas être lu ;
- un RAR ou un 7z ;
- un zip qui contient une de ces archives, à n'importe quelle profondeur ;
- un zip trop profond ou trop gros pour être examiné en entier.

| Paramètre | Ce qu'il limite |
|---|---|
| `$maxLevels` | Le nombre d'archives emboîtées, le fichier compris. Un graphique dans un document Word contient un classeur : deux niveaux. |
| `$maxEntries` | Le nombre de fichiers examinés, toutes archives confondues. |
| `$maxBytes` | La taille des archives internes une fois décompressées, toutes ensemble. Elles sont écrites dans le dossier temporaire du système, puis supprimées. |

À savoir :

- une archive se reconnaît à ses premiers octets, jamais à son nom ;
- les documents Office et OpenDocument récents sont des zip : ils sont examinés comme eux ;
- un tar, un gzip ou une image disque donnent `false` : la fonction ne reconnaît que le zip, le RAR et le 7z ;
- un document Office protégé par un mot de passe n'est pas un zip :
  [`isLockedDocument`](../files/mime.md#islockeddocument) le reconnaît ;
- la fonction ne lève jamais d'exception. Dans le doute, elle répond `true` ; si le chemin n'est pas un fichier, `false`.

## Principes communs

1. **Pas de subprocess, à une exception mesurée près.** `zip` passe par `ZipArchive`, et `tar` passait par `PharData` — portable, scriptable, testable, au prix d'une limite de taille. Pour tar, ce prix s'est révélé rédhibitoire : 311,8 secondes contre 2,1 sur le même arbre de 96 Mo, et un refus pur et simple de tout nom de fichier au-delà de 100 octets. Donc la **création d'archives tar** utilise le GNU tar du système quand il y en a un, et se rabat sur `PharData` partout ailleurs, en produisant les mêmes archives dans les deux cas. Et l'**extraction** a suivi en 1.5.0, pour une raison différente : décompresser avec `PharData` lui fait réécrire l'archive, donc la limite des 100 octets s'appliquait aussi à la lecture — la bibliothèque ne savait plus relire certaines archives qu'elle venait d'écrire. L'inspection, la validation et l'intégralité de `zip` demeurent en PHP pur. Voir [comment une archive tar est construite, et extraite](tar-engine.md).
2. **Dossiers vides préservés.** `tar` comme `zip` préservent les sous-dossiers vides via `addEmptyDir`.
3. **Sécurité à l'extraction.** `untar` et `unzip` détectent les tentatives de **path traversal** (`..`) — protection *Zip Slip* / *Tar Slip*. `unzip` ajoute des plafonds **anti-bombe** (`maxEntries`, `maxSize`).
4. **Validation à plusieurs niveaux.** Extension (rapide) → MIME via `finfo` → structure (parse).

## Cas d'usage typique

```php
use function oihana\files\archive\zip\{ zipDirectory , unzip , zipFileInfo } ;
use oihana\files\enums\ZipOption;

// 1. Créer une archive d'un dossier
$archive = zipDirectory( '/var/www/site' , null , '/backups/site.zip' ) ;

// 2. Inspecter
$info = zipFileInfo( $archive ) ;
echo "Fichiers : {$info['fileCount']}, taille : {$info['totalSize']} bytes" ;

// 3. Extraire ailleurs, avec garde-fous anti-bombe
unzip( $archive , '/tmp/restored' , [
    ZipOption::MAX_SIZE => 200 * 1024 * 1024 ,
]) ;
```

## ⚠ Limites connues

- **Grosses archives** (> quelques Go) : `ZipArchive`, et `PharData` là où il reste le moteur, chargent des index en mémoire. La création d'une archive tar n'a plus ce plafond là où un GNU tar est disponible — [vérifier quel moteur est en place](tar-engine.md#savoir-quel-moteur-est-en-place).
- **Symlinks (tar)** : `PharData` recrée le symlink, pas la cible.
- **`validateTarStructure`** ne supporte pas les tars compressés (décompresser d'abord).
- **Permissions Windows (zip)** : un zip sans attributs `OPSYS_UNIX` n'a pas de mode à restaurer — `unzip(..., keepPermissions: true)` laisse alors le mode par défaut.

## Voir aussi

- [Créer un tar](tar.md) · [Extraire un tar](untar.md)
- [Créer un zip](zip.md) · [Extraire un zip](unzip.md)
- [Énumérations](../enums.md) — `CompressionType`, `TarExtension`, `TarOption`, `TarInfo`, `ZipOption`, `ZipInfo`.
- [Exceptions](../exceptions.md) — `UnsupportedCompressionException`, `FileException`, `DirectoryException`.
- [Phar](../phar/README.md) — helpers Phar utilisés en interne par tar.
- [Sommaire FR](../README.md).
