# MIME et validation

Dix fonctions pour détecter, comparer et valider les types MIME des fichiers.

- [`getMimeType`](#getmimetype) — primitive de détection : retourne le MIME brut d'un fichier ou `null` (**ne lève jamais**).
- [`isTextFile`](#istextfile) — dit si le contenu d'un fichier est du texte, quel que soit son format (**retourne un `bool`**).
- [`isWebVttFile`](#iswebvttfile) — dit si un fichier est un WebVTT, les sous-titres d'une vidéo (**retourne un `bool`**).
- [`isLockedDocument`](#islockeddocument) — dit si un document bureautique s'ouvre avec un mot de passe (**retourne un `bool`**).
- [`getSoundMimeType`](#getsoundmimetype) — reconnaît un son dans un MP4 ou un WebM sans image (**retourne un type ou `null`**).
- [`normalizeMimeType`](#normalizemimetype) — ramène un nom de type au nom de référence de son format (`audio/x-wav` → `audio/wav`).
- [`validateMimeType`](#validatemimetype) — vérifie que le MIME d'un fichier figure dans une liste autorisée (**lève** si non).
- [`hasMimeType`](#hasmimetype) — teste si le MIME d'un fichier correspond à une liste (**retourne un `bool`**, match partiel).
- [`getImageMimeType`](#getimagemimetype) — résout et valide le MIME d'une image avec mapping format/MIME.
- [`matchesMimeType`](#matchesmimetype) — compare un type déjà détecté à une liste, jokers compris (`image/*`).

> 💡 Ces fonctions s'appuient sur l'extension PHP **`ext-fileinfo`** (requise par `oihana/php-files`). Pour le catalogue typé des MIME, voir [enums.md](../enums.md) (`FileMimeType`, `ImageMimeType`, `AudioMimeType`, `VideoMimeType`).

---

## `getMimeType`

```php
getMimeType( string $file ) : ?string
```

Primitive bas niveau qui détecte le MIME d'un fichier via `finfo` et retourne la chaîne brute (`text/plain`, `application/zip`, …) **sans aucune normalisation**.

La fonction **ne lève jamais** : elle retourne `null` quand le chemin n'est pas un fichier ou quand la détection échoue (y compris résultat vide). Le choix de réaction (booléen, libellé de repli `'unknown'`, …) revient à l'appelant.

```php
use function oihana\files\getMimeType;

getMimeType( '/uploads/notes.txt'   ) ; // 'text/plain'
getMimeType( '/uploads/archive.zip' ) ; // 'application/zip'
getMimeType( '/uploads/missing'     ) ; // null
getMimeType( '/uploads'             ) ; // null (dossier)
```

> 💡 C'est la brique mutualisée derrière [`hasMimeType`](#hasmimetype), [`getImageMimeType`](#getimagemimetype),
> [`tarFileInfo`](../archive/untar.md) et [`zipFileInfo`](../archive/unzip.md), qui l'enrichissent d'une liste blanche,
> d'un mapping format→MIME ou d'un repli `'unknown'`.

---

## `isTextFile`

```php
isTextFile( string $file ) : bool
```

Dit si le contenu d'un fichier est du **texte**, quel que soit son format : une note, un CSV, un script, une page.
`finfo` lit l'encodage du contenu et répond `binary` quand ce n'est pas du texte.

```php
use function oihana\files\isTextFile;

isTextFile( '/uploads/notes.md'  ) ; // true
isTextFile( '/uploads/logo.svg'  ) ; // true — une image, écrite en texte
isTextFile( '/uploads/photo.jpg' ) ; // false
isTextFile( '/uploads/missing'   ) ; // false
```

**À quoi elle sert.** `getMimeType()` se trompe souvent sur un texte : un Markdown qui contient un exemple de code peut
être lu `application/javascript` ou `text/html`. `isTextFile()` répond à une autre question, plus sûre : y a-t-il
seulement du texte dans ce fichier ?

À savoir :

- l'ASCII, l'UTF-8, l'UTF-16 avec sa marque d'ordre et les anciens encodages (Latin-1, Windows-1252) sont du texte ;
- un RTF, un SVG et certains PDF sont écrits en texte : la réponse est `true`. Pour connaître le format, utiliser
  [`getMimeType`](#getmimetype) ;
- un fichier vide n'a pas d'encodage : la réponse est `false` ;
- seul le début du fichier est lu (64 Kio, mesuré avec PHP 8.4). Un texte suivi d'octets binaires plus loin est encore
  pris pour du texte.

---

## `isWebVttFile`

```php
isWebVttFile( string $file ) : bool
```

Dit si un fichier est un **WebVTT**, le format de sous-titres que lisent les navigateurs.

```php
use function oihana\files\isWebVttFile;

isWebVttFile( '/uploads/film.fr.vtt' ) ; // true
isWebVttFile( '/uploads/film.fr.srt' ) ; // false
isWebVttFile( '/uploads/film.mp4'    ) ; // false
isWebVttFile( '/uploads/missing'     ) ; // false
```

La fonction vérifie trois choses, sans tenir compte du nom du fichier :

- il commence par le mot `WEBVTT` ;
- il est écrit en UTF-8, le seul encodage du format ;
- il contient au moins un texte avec ses temps (`00:01.000 --> 00:04.000`).

À savoir :

- la fonction ne valide pas chaque sous-titre : le lecteur ignore ceux qui contiennent une erreur ;
- un SubRip (`.srt`) n'est pas un WebVTT : la réponse est `false` ;
- un fichier qui commence comme un WebVTT est lu en entier, en mémoire. Vérifier sa taille avant, s'il vient de l'extérieur ;
- la fonction ne lève jamais d'exception : un fichier absent ou illisible donne `false`.

---

## `isLockedDocument`

```php
isLockedDocument( string $file ) : bool
```

Dit si un document bureautique demande un **mot de passe** pour s'ouvrir. Aucun programme ne peut alors lire son contenu,
et un antivirus peut le déclarer sain sans l'avoir examiné.

```php
use function oihana\files\isLockedDocument;

isLockedDocument( '/uploads/prices.xlsx' ) ; // true  — il s'ouvre avec un mot de passe
isLockedDocument( '/uploads/letter.docx' ) ; // false
isLockedDocument( '/uploads/missing'     ) ; // false
```

La fonction reconnaît les documents Word, Excel et PowerPoint, récents et anciens, et les documents OpenDocument.

À savoir :

- un PDF ou une archive avec un mot de passe donne `false`. Pour une archive, utiliser
  [`isOpaqueArchive`](../archive/README.md#isopaquearchive) ;
- un ancien document Office (`.doc`, `.xls`, `.ppt`) est lu en entier, en mémoire ;
- la fonction ne lève jamais d'exception : un fichier absent ou illisible donne `false`.

---

## `getSoundMimeType`

```php
getSoundMimeType( string $file ) : ?string
```

Donne le type **son** d'un MP4 ou d'un WebM qui ne contient aucune image : `audio/mp4` ou `audio/webm`. Pour tout autre
fichier, la réponse est `null`.

```php
use function oihana\files\getSoundMimeType;

getSoundMimeType( '/uploads/note.mp4'  ) ; // 'audio/mp4'  — une voix, que finfo dit video/mp4
getSoundMimeType( '/uploads/note.webm' ) ; // 'audio/webm' — une voix, que finfo dit video/webm
getSoundMimeType( '/uploads/film.mp4'  ) ; // null
getSoundMimeType( '/uploads/song.mp3'  ) ; // null — finfo répond audio/mpeg
```

**À quoi elle sert.** Le MP4 et le WebM sont des conteneurs : le même format porte un film, ou une voix seule. `finfo` ne
lit que le début du fichier, et répond `video/mp4` ou `video/webm` pour une voix enregistrée dans un navigateur.
`getSoundMimeType()` lit la liste des pistes : au moins une piste de son et aucune piste d'images, c'est un son.

À savoir :

- un fichier que `finfo` dit déjà être un son (MP3, OGG, M4A) donne `null` : [`getMimeType`](#getmimetype) suffit ;
- un fichier coupé ou abîmé, dont les pistes ne se lisent pas, donne `null` : rien n'est deviné ;
- la pochette d'un album n'est pas une piste d'images : le fichier reste un son ;
- un MOV qui ne contient que du son donne `null` : `finfo` le dit `video/quicktime`, et il n'est pas lu ;
- seule la description des pistes est lue, jamais le film : la taille du fichier ne compte pas.

Pour garder le type de `finfo` quand le fichier n'est pas un son :

```php
$mimeType = getSoundMimeType( $file ) ?? getMimeType( $file ) ;
```

Les pistes se lisent aussi seules, avec `tracks\readMp4Tracks( $stream )` et `tracks\readWebmTracks( $stream )` : chacune
donne la liste des pistes dans leur ordre ([`TrackType`](../enums.md#tracktype)), ou `null` quand le fichier ne se lit pas.

---

## `normalizeMimeType`

```php
normalizeMimeType( string $mimeType ) : string
```

Ramène un nom de type au **nom de référence de son format** : minuscules, paramètres retirés
(`audio/wav; codecs=1` → `audio/wav`), puis un alias de la table
[`MimeTypeAlias::ALIASES`](../enums.md#mimetypealias) remplacé par le nom que le catalogue utilise. Un nom
absent de la table revient nettoyé, inchangé sinon.

**Pourquoi.** Un même format porte souvent plusieurs noms : `finfo` répond `audio/x-wav` pour un WAV, quand
le catalogue connaît `audio/wav` ; `text/xml` pour un XML, quand il connaît `application/xml` ; `text/rtf` pour un
RTF, quand il connaît `application/rtf`. Lus comme
des chaînes différentes, le même fichier n'avait pas d'extension (`FileMimeType::getExtension()`) et était
**refusé** par `validateMimeType()` face à une liste qui nomme le format autrement.

```php
use function oihana\files\normalizeMimeType;

normalizeMimeType( 'audio/x-wav'             ) ; // 'audio/wav'
normalizeMimeType( 'Text/XML; charset=utf-8' ) ; // 'application/xml'
normalizeMimeType( 'audio/x-m4a'             ) ; // 'audio/mp4'
normalizeMimeType( 'image/png'               ) ; // 'image/png'
```

Chaque alias désigne **le même format** que son nom de référence : normaliser ne fait jamais passer un
format pour un autre. `audio/webm`, un son seul dans un WebM, reste donc `audio/webm` : c'est un autre type que
`video/webm`, et [`getSoundMimeType`](#getsoundmimetype) dit lequel des deux un fichier porte.

---

## `validateMimeType`

```php
validateMimeType( string $file , array $allowedMimeTypes ) : void
```

Vérifie que le **MIME du fichier** (détecté par `mime_content_type()`) figure dans la liste fournie. Lève `FileException` sinon.

### Détection

Utilise `mime_content_type()` natif, qui s'appuie sur la base *magic* de `libmagic` via `ext-fileinfo`. La détection est basée sur le **contenu réel** du fichier (premiers octets) — un `.txt` renommé en `.pdf` est détecté comme `text/plain`.

### Normalisation de la liste

Le paramètre `$allowedMimeTypes` accepte :

- une liste plate : `['image/png', 'image/jpeg']` ;
- une liste de listes (utile pour grouper) : `[['image/png', 'image/jpeg'], ['application/pdf']]`.

Les listes imbriquées sont aplaties via `array_merge`, puis toutes les valeurs sont **lowercased** et dédupliquées.

### Comparaison

Le type détecté **et** chaque type de la liste sont ramenés au nom de référence de leur format
([`normalizeMimeType`](#normalizemimetype)), puis comparés strictement. `['audio/wav']` accepte donc un WAV
que `finfo` répond `audio/x-wav`, et `['audio/x-wav']` un WAV répondu `audio/wav` : seul compte le format.
Un autre format reste refusé — une image ne passe jamais pour un script. Le message d'erreur cite le type
**tel que `finfo` l'a répondu**.

Une voix enregistrée dans un navigateur est un son : `['audio/webm']` et `['audio/mp4']` l'acceptent, bien que `finfo`
réponde une vidéo, et refusent un film ([`getSoundMimeType`](#getsoundmimetype)).

> ⚠️ Une liste qui admet `video/webm` ou `video/mp4` accepte aussi cette voix, puisque c'est le type que `finfo` répond.

**Pas de wildcard** (`image/*` n'est pas supporté — il faut lister les types explicitement).

### Exemples

```php
use function oihana\files\validateMimeType;
use oihana\files\exceptions\FileException;

// 1. Validation simple
validateMimeType( '/upload/doc.pdf' , [ 'application/pdf' ] ) ;
// OK si le fichier est bien un PDF

validateMimeType( '/upload/doc.pdf' , [ 'image/png' , 'image/jpeg' ] ) ;
// FileException: Invalid MIME type for file ".../doc.pdf".
// Expected one of [image/png, image/jpeg], but got "application/pdf".

// 2. Acceptation d'un groupe
validateMimeType( '/upload/photo.jpg' , [
    [ 'image/png' , 'image/jpeg' , 'image/webp' ] ,
    [ 'application/pdf' ] ,
]) ;
// OK pour PNG, JPEG, WEBP et PDF

// 3. Avec ImageMimeType (typed)
use oihana\files\enums\ImageMimeType;

validateMimeType( $uploadedFile , [
    ImageMimeType::JPG ,
    ImageMimeType::PNG ,
    ImageMimeType::WEBP ,
]) ;
```

### Erreurs possibles

| Cas                                       | Exception | Message |
|-------------------------------------------|-----------|---------|
| `mime_content_type()` retourne `false`    | `FileException` | "Unable to determine MIME type for file ..." |
| MIME pas dans la liste                    | `FileException` | "Invalid MIME type for file ... Expected one of [...], but got ..." |

> 💡 **Cas d'usage typique** : validation d'upload utilisateur. Combiner avec `assertFile` qui peut prendre directement un paramètre `$expectedMimeTypes` (voir [assertions.md](assertions.md#assertfile)).
>
> ```php
> assertFile( $uploadedPath , [ ImageMimeType::JPG , ImageMimeType::PNG ] ) ;
> // En une ligne : existe + lisible + MIME autorisé
> ```

---

## `hasMimeType`

```php
hasMimeType( string $filePath , string|array $mimeTypes ) : bool
```

Teste si le MIME d'un fichier (détecté via `finfo`) **contient** l'une des chaînes fournies. Contrairement à `validateMimeType`, cette fonction **retourne un `bool`** (ne lève pas) et fait un **match partiel** (`str_contains`).

| Aspect | `hasMimeType` | `validateMimeType` |
|---|---|---|
| Retour | `bool` | `void` (lève) |
| Détection | `finfo_*` | `mime_content_type` |
| Comparaison | **partielle** (`str_contains`) | exacte (`in_array`) |
| Fichier absent | `false` | `FileException` |

La détection est déléguée à [`getMimeType`](#getmimetype). `$mimeTypes` accepte une **chaîne unique ou un tableau** (normalisé via `oihana\core\arrays\toArray`). Le match partiel accepte les MIME suffixés (ex. `application/zip; charset=binary`).

```php
use function oihana\files\hasMimeType;

// Chaîne unique
hasMimeType( '/uploads/archive.zip' , 'application/zip' ) ;        // true
// Liste
hasMimeType( '/uploads/notes.txt'   , [ 'application/zip' ] ) ;    // false
// Fragment de MIME (match partiel)
hasMimeType( '/uploads/notes.txt'   , [ 'text/' ] ) ;             // true (text/plain)
// Fichier absent
hasMimeType( '/uploads/missing.bin' , [ 'text/plain' ] ) ;        // false
```

> 💡 C'est la brique mutualisée derrière [`hasTarMimeType`](../archive/untar.md#hastarmimetype) et [`hasZipMimeType`](../archive/unzip.md#haszipmimetype), qui l'appellent avec leur liste de MIME par défaut.

---

## `getImageMimeType`

```php
getImageMimeType(
    string  $file ,
    ?string $format = null ,
    array   $allowedFormats = [ /* défauts ci-dessous */ ]
) : string
```

**Résout et valide** le MIME d'une image, avec un mapping optionnel **format attendu → MIME**.

### Mapping par défaut

```php
[
    ImageFormat::AVIF => ImageMimeType::AVIF , // 'image/avif'
    ImageFormat::JPG  => ImageMimeType::JPG  , // 'image/jpeg'
    ImageFormat::JPEG => ImageMimeType::JPEG , // 'image/jpeg'
    ImageFormat::PNG  => ImageMimeType::PNG  , // 'image/png'
    ImageFormat::GIF  => ImageMimeType::GIF  , // 'image/gif'
    ImageFormat::SVG  => ImageMimeType::SVG  , // 'image/svg+xml'
    ImageFormat::WEBP => ImageMimeType::WEBP , // 'image/webp'
]
```

### Logique de retour

1. **`$format` est fourni ET présent dans `$allowedFormats`** :
   - Si le MIME réel du fichier contient le MIME attendu → retourne le **MIME canonique** (`ImageMimeType::*`).
   - Sinon → retourne le **MIME réel** détecté.

2. **`$format` est null ou absent du mapping** :
   - Retourne le **MIME réel** détecté.

> 💡 La fonction permet donc :
>
> - de **canonicaliser** un MIME (par exemple, `image/x-png` détecté → retourner `image/png` si le format `'png'` est attendu) ;
> - de fallback gracieusement quand le MIME réel ne correspond pas à l'attendu (au lieu de lever une exception).

### Détection technique

Délègue la détection à [`getMimeType`](#getmimetype) (`finfo_open(FILEINFO_MIME_TYPE)` + `finfo_file()`) — équivalent fonctionnel de `mime_content_type()` mais plus configurable.

Appelle [`assertFile`](assertions.md#assertfile) en amont — lève `FileException` si le fichier n'existe pas ou n'est pas lisible.

### Exemples

```php
use function oihana\files\images\getImageMimeType;
use oihana\files\enums\ImageFormat;
use oihana\files\enums\ImageMimeType;

// Sans format : retourne le MIME détecté
echo getImageMimeType( '/path/to/image.png' ) ;
// → 'image/png'

// Avec format : canonicalisation
echo getImageMimeType( '/path/to/image.jpg' , 'jpg' ) ;
// → 'image/jpeg'  (canonicalisé via le mapping JPG)

// Avec ImageFormat enum
echo getImageMimeType( $path , ImageFormat::WEBP ) ;
// → 'image/webp'

// Mapping custom (limiter aux formats acceptés)
echo getImageMimeType( $path , 'png' , [
    ImageFormat::PNG  => ImageMimeType::PNG ,
    ImageFormat::JPEG => ImageMimeType::JPEG ,
]) ;
// Refuse implicitement les autres formats — si le fichier est WEBP, retourne le MIME réel ('image/webp')
```

### Cas d'usage : pipeline d'upload

```php
use function oihana\files\images\getImageMimeType;
use function oihana\files\validateMimeType;
use oihana\files\enums\ImageMimeType;

function handleUpload( string $uploadPath , string $declaredFormat ) {
    $mime = getImageMimeType( $uploadPath , $declaredFormat ) ;

    // Vérifier que le MIME canonique fait partie d'une whitelist stricte
    validateMimeType( $uploadPath , [
        ImageMimeType::JPG ,
        ImageMimeType::PNG ,
        ImageMimeType::WEBP ,
    ]) ;

    // À ce stade, on a un MIME canonique et un fichier accepté
    // ...
}
```

---

## `matchesMimeType`

```php
matchesMimeType( string $mimeType , array $accepted , array $neverByWildcard = [ ImageMimeType::SVG ] ) : bool
```

Compare un type **déjà détecté** à une liste de types admis, où un type peut finir par un joker : `image/webp` entre
dans `image/*`. Elle ne lit aucun fichier : le type vient de [`getMimeType`](#getmimetype), jamais de ce qu'un client
déclare ni d'une extension. Les deux côtés passent par [`normalizeMimeType`](#normalizemimetype) : paramètres retirés,
alias ramenés au nom de référence.

**Un joker n'accepte jamais les types de `$neverByWildcard`** — par défaut le SVG, une image qui peut porter un
script. Une liste qui veut des SVG écrit `image/svg+xml` en toutes lettres.

```php
use function oihana\files\matchesMimeType ;

matchesMimeType( 'image/webp'    , [ 'image/*' ] ) ;                   // true
matchesMimeType( 'audio/x-wav'   , [ 'audio/wav' ] ) ;                 // true  : un alias
matchesMimeType( 'image/svg+xml' , [ 'image/*' ] ) ;                   // false : jamais par un joker
matchesMimeType( 'image/svg+xml' , [ 'image/*' , 'image/svg+xml' ] ) ; // true  : nommé en toutes lettres
matchesMimeType( 'text/html'     , [ 'image/*' , 'application/pdf' ] ) ; // false
```

Différence avec `validateMimeType` : celle-ci lit le fichier et lève une exception ; `matchesMimeType` compare des
noms, comprend les jokers et rend un booléen — l'appelant choisit son erreur.

---

## Comparaison rapide

| Fonction             | Détection MIME      | Whitelist | Mapping format→MIME | Lève exception |
|----------------------|---------------------|-----------|---------------------|---|
| `getMimeType`        | `finfo_*` | Non | Non | Jamais (`?string`) |
| `isTextFile`         | — (l'encodage, par `finfo_*`) | Non | Non | Jamais (`bool`) |
| `isWebVttFile`       | — (le contenu du fichier) | Non | Non | Jamais (`bool`) |
| `isLockedDocument`   | — (la structure du document) | Non | Non | Jamais (`bool`) |
| `getSoundMimeType`   | `getMimeType`, puis les pistes | Non | Non | Jamais (`?string`) |
| `normalizeMimeType`  | — (un nom de type) | Non | Alias → nom de référence | Jamais (`string`) |
| `validateMimeType`   | `mime_content_type`, puis `getSoundMimeType` | Oui (obligatoire, noms normalisés) | Non | Si pas dans liste |
| `hasMimeType`        | `getMimeType` | Oui (match partiel) | Non | Jamais (`bool`) |
| `getImageMimeType`   | `getMimeType` | Indirect (via `$allowedFormats`) | Oui | Si fichier inexistant |
| `matchesMimeType`    | — (un type déjà détecté) | Oui (jokers `image/*`, sans SVG) | Alias → nom de référence | Jamais (`bool`) |
| `assertFile`         | Délègue à `validateMimeType` (3e arg) | Oui (optionnel) | Non | Si validation échoue |

---

## Voir aussi

- [Assertions](assertions.md#assertfile) — `assertFile` avec validation MIME intégrée.
- [Énumérations](../enums.md) — `FileMimeType` (catalogue complet), `MimeTypeAlias` (les autres noms d'un format), `ImageMimeType`, `AudioMimeType`, `VideoMimeType`, `ImageFormat`.
- [Exceptions](../exceptions.md) — `FileException`.
- [Vue d'ensemble](README.md).
