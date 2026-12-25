# Catalogue des énumérations

`oihana/php-files` expose **19 classes d'énumérations** (constantes typées) + **3 traits MIME** sous `oihana\files\enums\`. Toutes sont des **classes de constantes**, pas des `enum` natifs PHP — elles utilisent (sauf `MimeTypeAlias`, une simple table) le trait [`ConstantsTrait`](getting-started/dependencies.md#oihanaphp-reflect) qui expose `enum()`, `getAll()`, etc.

> 💡 Pourquoi des classes de constantes plutôt que des `enum` PHP 8.1 ? Les `enum` natifs ne permettent pas l'**héritage** ni les **constantes composées** (array). Les classes de constantes permettent par exemple `FileMimeType::AI = ['application/postscript', 'application/illustrator']` (MIME multiple) — impossible avec un `enum` natif.

## Vue d'ensemble par catégorie

| Catégorie | Classes |
|---|---|
| **MIME types** | [`FileMimeType`](#filemimetype), [`MimeTypeAlias`](#mimetypealias), [`ImageMimeType`](#imagemimetype), [`AudioMimeType`](#audiomimetype), [`VideoMimeType`](#videomimetype), [`TrackType`](#tracktype) |
| **Extensions de fichier** | [`FileExtension`](#fileextension), [`TarExtension`](#tarextension) |
| **Formats & compression** | [`CompressionType`](#compressiontype), [`ImageFormat`](#imageformat), [`ImageColor`](#imagecolor), [`ImageFit`](#imagefit), [`ImageProfile`](#imageprofile), [`SvgThreat`](#svgthreat), [`FileSizeUnit`](#filesizeunit) |
| **Options (clés de tableaux)** | [`FindFilesOption`](#findfilesoption), [`FindFileOption`](#findfileoption), [`MakeFileOption`](#makefileoption), [`MakeDirectoryOption`](#makedirectoryoption), [`RecursiveFilePathsOption`](#recursivefilepathsoption), [`TarOption`](#taroption), [`WriteImageOption`](#writeimageoption), [`ZipOption`](#zipoption) |
| **Modes / énumérations métier** | [`FindMode`](#findmode) |
| **Résultats structurés (clés)** | [`OwnershipInfo`](#ownershipinfo), [`TarInfo`](#tarinfo), [`ZipInfo`](#zipinfo) |
| **État interne** | [`CanonicalizeBuffer`](#canonicalizebuffer) |
| **Traits réutilisables** | [`ImageMimeTypeTrait`, `AudioMimeTypeTrait`, `VideoMimeTypeTrait`](#traits-mime) |

---

## MIME types

### `FileMimeType`

**Catalogue principal** de types MIME — **90 constantes** couvrant documents, images, audio, vidéo, archives, formats spécialisés (`cbor`, `cose`, `cose.enc`).

Inclut les types **composés** (constante = array) pour les formats qui peuvent matcher plusieurs MIME : par exemple `FileMimeType::AI = ['application/postscript', 'application/illustrator']`.

```php
use oihana\files\enums\FileMimeType;

FileMimeType::PDF  ;  // 'application/pdf'
FileMimeType::JSON ;  // 'application/json'
FileMimeType::CBOR ;  // 'application/cbor'

// Multi-MIME
FileMimeType::AI ;   // ['application/postscript', 'application/illustrator']
```

Méthodes utilitaires (héritées de `ConstantsTrait`) : `getAll()`, `enum()`, etc.

`FileMimeType::getExtension( $mimeType )` rend l'extension d'un type, ou la liste triée quand le format en
a plusieurs (`image/jpeg` → `['.jpeg', '.jpg']`, `text/markdown` → `['.markdown', '.md']`). Le type est d'abord normalisé
([`normalizeMimeType`](files/mime.md#normalizemimetype)) : la casse et les paramètres ne comptent pas, et un
alias trouve l'extension de son format (`audio/x-wav` → `.wav`, `text/xml` → `.xml`).
`application/octet-stream` — ce que `finfo` répond pour un contenu qu'il ne reconnaît pas — rend `null` :
aucune extension ne s'en déduit, même si `.app`, `.db`, `.enc` et `.tar.gz.enc`, sans type propre, sont
déclarés avec lui (`getFromExtension( '.db' )` rend toujours `application/octet-stream`).

### `MimeTypeAlias`

Les **autres noms** d'un même format, chacun relié au nom que `FileMimeType` utilise — la table que lit
[`normalizeMimeType`](files/mime.md#normalizemimetype). Ce n'est pas une constante de `FileMimeType` : toutes
les constantes d'une classe qui utilise `ConstantsTrait` sont lues comme des types.

| Alias | Nom de référence | Origine |
|---|---|---|
| `audio/x-wav` | `audio/wav` | répondu par `finfo` (mesuré, PHP 8.4) |
| `audio/x-hx-aac-adts` | `audio/aac` | répondu par `finfo` (mesuré) |
| `audio/x-m4a` | `audio/mp4` | répondu par `finfo` pour un M4A d'Apple (mesuré) |
| `text/rtf` | `application/rtf` | répondu par `finfo` (mesuré) |
| `text/xml` | `application/xml` | répondu par `finfo` (mesuré) |
| `video/x-m4v` | `video/mp4` | répondu par `finfo` pour un M4V d'Apple (mesuré) |
| `audio/wave`, `audio/vnd.wave` | `audio/wav` | anciens noms |
| `audio/x-aac` | `audio/aac` | ancien nom |
| `audio/x-flac` | `audio/flac` | ancien nom |
| `image/x-ms-bmp` | `image/bmp` | ancien nom |
| `application/x-gzip` | `application/gzip` | ancien nom |

`MimeTypeAlias::UNKNOWN_BINARY` vaut `application/octet-stream`, le type d'un contenu non reconnu.
`MimeTypeAlias::BINARY_ENCODING` vaut `binary`, l'encodage que `finfo` répond pour un contenu qui n'est pas du texte :
[`isTextFile`](files/mime.md#istextfile) le lit.
`MimeTypeAlias::SAME_EXTENSION` relie deux types **différents** qui partagent une extension : `audio/webm`, un son dans un
WebM, s'enregistre sous `.webm` comme `video/webm`. L'extension `.webm`, seule, désigne la vidéo.

### `ImageMimeType`

**14 constantes** pour les images : `AVIF`, `BMP`, `CUR`, `GIF`, `HEIC`, `HEIF`, `ICO`, `JPEG`, `JPG`, `PNG`, `SVG`, `TIF`, `TIFF`, `WEBP`.

Délègue ses constantes au trait [`ImageMimeTypeTrait`](#traits-mime) — permet à n'importe quelle classe d'enum custom de les hériter.

```php
ImageMimeType::JPG  ;  // 'image/jpeg'
ImageMimeType::SVG  ;  // 'image/svg+xml'
ImageMimeType::AVIF ;  // 'image/avif'
```

### `AudioMimeType`

**8 constantes** : `AAC`, `FLAC`, `M4A`, `MP3`, `OGG`, `WAV`, `WEBM_AUDIO`, `WMA`. Via [`AudioMimeTypeTrait`](#traits-mime).

### `VideoMimeType`

**10 constantes** : couvre MP4, WebM, AVI, MKV, MOV, etc. Via [`VideoMimeTypeTrait`](#traits-mime).

### `TrackType`

**3 contenus** d'une piste de MP4 ou de WebM — `audio` (du son), `video` (des images), `other` (des sous-titres, des
chapitres…). Utilisé par [`getSoundMimeType`](files/mime.md#getsoundmimetype).

### Traits MIME

Les **3 traits** (`AudioMimeTypeTrait`, `ImageMimeTypeTrait`, `VideoMimeTypeTrait`) découplent la déclaration des constantes du choix de la classe. Permet de **composer** :

```php
class MediaMimeType
{
    use ConstantsTrait , AudioMimeTypeTrait , VideoMimeTypeTrait ;
}

MediaMimeType::MP3 ; // 'audio/mpeg'
MediaMimeType::MP4 ; // 'video/mp4'
```

---

## Extensions de fichier

### `FileExtension`

**91 constantes** — la classe la plus volumineuse. Couvre toutes les extensions standards (images, audio, vidéo, documents, archives, code source) **avec le point** :

```php
FileExtension::PNG    ;  // '.png'
FileExtension::TAR_GZ ;  // '.tar.gz'
FileExtension::CBOR   ;  // '.cbor'
FileExtension::COSE   ;  // '.cose'
FileExtension::ENCRYPTED ; // '.enc'
```

#### Méthodes utilitaires

| Méthode | Rôle |
|---|---|
| `getFromMimeType( string $mimeType ): array\|string\|null` | Extension(s) correspondant à un MIME donné. |
| `getMimeType( string $extension ): string\|array\|null` | MIME correspondant à une extension (inverse). |
| `getMultiplePartExtensions( ?array $customs = [] ): array` | Liste des extensions composées (`.tar.gz`, `.blade.php`...). Utilisée par [`getBaseFileName`](files/system.md#getbasefilename) et [`getFileExtension`](files/system.md#getfileextension). |
| `resetCaches(): void` | Vide les caches internes (mappings extension ↔ MIME). |

### `TarExtension`

**12 constantes** spécifiques aux archives tar :

```
.tar, .tar.gz, .tar.bz2, .tar.xz, .tar.lz, .tar.lzo, .tar.lzma, .tar.zst, .tar.Z, .tbz2, .txz, .tgz
```

#### Méthodes utilitaires

| Méthode | Rôle |
|---|---|
| `getExtensionForCompression( string $compression ): string` | Renvoie l'extension complète pour un type de compression (`gzip` → `.tar.gz`). Lève `UnsupportedCompressionException`. |
| `getCompressionExtension( string $compression ): string` | Renvoie uniquement le suffixe de compression (`gzip` → `.gz`). |

---

## Formats & compression

### `CompressionType`

**8 constantes** + 3 méthodes utilitaires :

| Constante | Valeur |
|---|---|
| `NONE` | `'none'` |
| `GZIP` | `'gzip'` |
| `BZIP2` | `'bzip2'` |
| `ZIP` | `'zip'` |
| `LZ4` | `'lz4'` |
| `LZMA` | `'lzma'` |
| `XZ` | `'xz'` |
| `ZSTD` | `'zstd'` |

> ⚠ Les 8 constantes sont des **noms de formats**, pas la liste de ce que la bibliothèque écrit. [`tar`](archive/tar.md) / [`untar`](archive/untar.md) acceptent `NONE`, `GZIP`, `BZIP2`, et depuis la 1.5.0 `XZ` et `ZSTD` — ces deux-là **seulement là où il y a un GNU tar et leur programme**, donc la réponse dépend de la machine : [`tarWritableCompressions()`](archive/tar-engine.md#les-fonctions-du-moteur) la donne. `LZMA` et `LZ4` ne sont jamais écrits (`xz` remplace le premier, GNU tar n'a pas de drapeau pour le second). [`zip`](archive/zip.md) / [`unzip`](archive/unzip.md) acceptent **`ZIP`** (DEFLATE) et **`NONE`** (STORE). Toute autre valeur lève `UnsupportedCompressionException`.

> 💡 `getFastCompressionTypes()` et `getHighRatioCompressionTypes()` classent les formats par propriété, et ne disent rien de ce que `tar()` peut produire : `LZ4` figure dans la première et n'est écrit par personne ici.

| Méthode | Renvoie |
|---|---|
| `getDefault()` | `'gzip'` |
| `getFastCompressionTypes()` | `[NONE, LZ4, ZSTD]` |
| `getHighRatioCompressionTypes()` | `[LZMA, XZ, BZIP2]` |

### `ImageFormat`

**14 formats** d'image **sans préfixe MIME** (juste l'extension sans point) — `avif`, `bmp`, `cur`, `gif`, `heic`, `heif`, `ico`, `jpeg`, `jpg`, `png`, `svg`, `tif`, `tiff`, `webp`.

Utilisé comme **clé** dans les mappings format → MIME, notamment par [`getImageMimeType`](files/mime.md#getimagemimetype).

### `ImageColor`

**4 noms de couleur** qu'Imagick comprend — `black`, `red`, `transparent`, `white`. Ex. : le fond transparent que
[`orientImage`](images/README.md#orientimage) laisse en tournant une image.

### `ImageFit`

**2 façons** d'ajuster une image dans un cadre — `contain` (l'image entière, réduite) et `cover` (le cadre rempli,
l'image découpée autour du centre). Utilisé par [`fitImage`](images/README.md#fitimage) et
[`fitDimensions`](images/README.md#fitdimensions).

### `ImageProfile`

**4 blocs de données** qu'une image peut porter à côté de ses pixels, nommés comme Imagick les nomme — `exif`
(l'appareil, la date, souvent la position), `icc` (le profil de couleur), `iptc` (légende, auteur), `xmp` (données
étendues, qui peuvent répéter la position). Utilisé par [`stripImageMetadata`](images/README.md#stripimagemetadata).

### `SvgThreat`

**8 raisons** de refuser un SVG — `doctype`, `event`, `externalReference`, `foreignContent`, `processingInstruction`,
`script`, `scriptAddress`, `unreadable`. Rendues par [`getSvgThreats`](images/README.md#getsvgthreats), qui décrit
chacune.

### `ExifDirectory`, `ExifTag`, `ExifType`, `IptcTag`, `CompassPoint`

Les noms de ce que lit [`readImageData`](images/README.md#readimagedata) et qu'écrivent
[`buildExifProfile`](images/README.md#buildexifprofile) et [`buildIptcBlock`](images/README.md#buildiptcblock) :

- `ExifDirectory` — les **3 répertoires** d'un bloc EXIF, tels que [`readExifProfile`](images/README.md#readexifprofile)
  les nomme : `main`, `exif` (la photo), `gps` (la position) ;
- `ExifTag` — les **16 numéros** d'entrée lus (`MAKE` = `0x010F`, `GPS_LATITUDE` = `0x0002`…) ; un numéro ne vaut que
  dans son répertoire ;
- `ExifType` — les **8 types** de valeur d'une entrée (`ASCII`, `SHORT`, `RATIONAL`…) et `SIZES`, les octets de chacun ;
- `IptcTag` — les **5 balises** IPTC, nommées comme `iptcparse()` les nomme : `1#090` (jeu de caractères), `2#025`
  (mots-clés), `2#080` (auteur), `2#116` (droit d'auteur), `2#120` (légende) ; et `UTF8`, la valeur qui annonce l'UTF-8 ;
- `CompassPoint` — les **4 côtés** d'une coordonnée : `N`, `S`, `E`, `W`.

### `FileSizeUnit`

**6 symboles d'unité** binaires (base 1024), du plus petit au plus grand — `B`, `KB`, `MB`, `GB`, `TB`, `PB`.

| Méthode | Renvoie |
|---|---|
| `ordered()` | `[B, KB, MB, GB, TB, PB]` (index = puissance de 1024) |

Utilisé par [`formatFileSize`](files/system.md#formatfilesize) pour rendre un nombre d'octets lisible.

---

## Options (clés de tableaux)

Ces classes définissent les **clés acceptées** par les fonctions qui prennent un tableau d'options. Convention : nom de classe au **singulier** terminé par `Option` (en majuscule).

### `FindFilesOption`

8 clés pour [`findFiles`](files/discovery.md#findfiles) : `FILTER`, `FOLLOW_LINKS`, `INCLUDE_DOTS`, `MODE`, `ORDER`, `PATTERN`, `RECURSIVE`, `SORT`.

### `FindFileOption`

> ⚠ **Déprécié (1.2.0)** — utiliser [`FindFilesOption`](#findfilesoption). C'est un **alias de compatibilité** : ses 8 constantes sourcent directement celles de `FindFilesOption` (valeurs garanties identiques). Sera retiré dans une version majeure future.

### `MakeFileOption`

9 clés pour [`makeFile`](files/creation.md#makefile) : `APPEND`, `CONTENT`, `FILE`, `FORCE`, `GROUP`, `LOCK`, `OVERWRITE`, `OWNER`, `PERMISSIONS`.

> ⚠ Ne pas confondre avec [`MakeFileOptions`](options/make-file-options.md#makefileoptions) (pluriel, classe DTO).

### `MakeDirectoryOption`

5 clés pour [`makeDirectory`](files/creation.md#makedirectory) : `GROUP`, `OWNER`, `PATH`, `PERMISSIONS`, `RECURSIVE`.

### `RecursiveFilePathsOption`

4 clés pour [`recursiveFilePaths`](files/discovery.md#recursivefilepaths) : `EXCLUDES`, `EXTENSIONS`, `MAX_DEPTH`, `SORTABLE`.

### `TarOption`

6 clés pour [`tar`](archive/tar.md#tar) / [`tarDirectory`](archive/tar.md#tardirectory) / [`untar`](archive/untar.md#untar) : `DRY_RUN`, `EXCLUDE`, `FILTER`, `KEEP_PERMISSIONS`, `OVERWRITE`, `METADATA`.

### `WriteImageOption`

5 clés pour [`writeImage`](images/README.md#writeimage) : `FORMAT`, `KEEP_COLOR_PROFILE`, `PERMISSIONS`, `QUALITY`,
`STRIP` — et leurs défauts `DEFAULT_FORMAT` (`webp`), `DEFAULT_PERMISSIONS` (`0644`), `DEFAULT_QUALITY` (`80`).

### `ZipOption`

9 clés pour [`zip`](archive/zip.md#zip) / [`zipDirectory`](archive/zip.md#zipdirectory) / [`unzip`](archive/unzip.md#unzip) :

| Constante | Valeur | Utilisée par |
|---|---|---|
| `COMPRESSION` | `'compression'` | `zip`, `zipDirectory` (DEFLATE / STORE) |
| `DRY_RUN` | `'dryRun'` | `unzip` |
| `EXCLUDE` | `'exclude'` | `zipDirectory` |
| `FILTER` | `'filter'` | `zipDirectory` |
| `KEEP_PERMISSIONS` | `'keepPermissions'` | `unzip` |
| `MAX_ENTRIES` | `'maxEntries'` | `unzip` (anti-bombe) |
| `MAX_SIZE` | `'maxSize'` | `unzip` (anti-bombe) |
| `METADATA` | `'metadata'` | `zipDirectory` |
| `OVERWRITE` | `'overwrite'` | `unzip` |

---

## Modes / énumérations métier

### `FindMode`

3 modes pour [`findFiles`](files/discovery.md#findfiles) :

| Constante | Valeur | Effet |
|---|---|---|
| `BOTH` | `'both'` | Fichiers + dossiers |
| `FILES` | `'files'` | Fichiers uniquement (défaut) |
| `DIRS` | `'dirs'` | Dossiers uniquement |

---

## Résultats structurés (clés)

Ces classes définissent les **clés des tableaux retournés** par certaines fonctions.

### `OwnershipInfo`

4 clés du tableau retourné par [`getOwnershipInfos`](files/system.md#getownershipinfos) — `GROUP`, `GID`, `OWNER`, `UID`.

> ⚠ Ne pas confondre avec [`OwnershipInfos`](options/make-file-options.md#ownershipinfos) (pluriel, classe DTO).

### `TarInfo`

6 clés du tableau retourné par [`tarFileInfo`](archive/tar.md#tarfileinfo) : `COMPRESSION`, `EXTENSION`, `FILE_COUNT`, `IS_VALID`, `TOTAL_SIZE`, `MIME_TYPE`.

### `ZipInfo`

6 clés du tableau retourné par [`zipFileInfo`](archive/zip.md#zipfileinfo) : `COMPRESSION`, `EXTENSION`, `FILE_COUNT`, `IS_VALID`, `TOTAL_SIZE`, `MIME_TYPE`.

---

## État interne

### `CanonicalizeBuffer`

**Buffer statique LRU** utilisé par [`canonicalizePath`](path/joining-and-normalizing.md#canonicalizepath) pour mémoïser les chemins déjà canonicalisés.

| Constante / propriété | Valeur | Rôle |
|---|---|---|
| `CLEANUP_THRESHOLD` | `1250` | Seuil de déclenchement du nettoyage. |
| `CLEANUP_SIZE` | `1000` | Taille cible après nettoyage (les 1000 plus récents sont conservés). |
| `$buffer` (static array) | `[]` | Map `path → canonical`. |
| `$bufferSize` (static int) | `0` | Compteur. |

> 💡 Tu peux **inspecter ou vider** ce buffer en debug : `CanonicalizeBuffer::$buffer = []`. Utile en tests si tu veux des mesures déterministes.

---

## Conventions de nommage

Récap des deux pièges récurrents :

| `Singulier` (classe de **clés**) | `Pluriel` (classe **DTO** étendant `Options`) |
|---|---|
| `oihana\files\enums\MakeFileOption` | `oihana\files\options\MakeFileOptions` |
| `oihana\files\enums\OwnershipInfo` | `oihana\files\options\OwnershipInfos` |

→ Les premiers sont des **constantes string** (clés d'un tableau associatif). Les seconds sont des **objets typés** avec propriétés publiques.

## Voir aussi

- [Pattern Options](options/README.md) — la classe abstraite `Options` utilisée par les DTO pluriels.
- [Options concrètes](options/make-file-options.md) — `MakeFileOptions` et `OwnershipInfos`.
- [Exceptions](exceptions.md) — `UnsupportedCompressionException` levée par `TarExtension::*` et `CompressionType` au-delà de gzip/bzip2/none.
- [Tips](tips.md) — pièges et conventions.
- [Sommaire FR](README.md).
