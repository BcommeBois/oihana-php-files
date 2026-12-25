# MIME and validation

Ten functions to detect, compare and validate MIME types of files.

- [`getMimeType`](#getmimetype) — detection primitive: returns a file's raw MIME or `null` (**never throws**).
- [`isTextFile`](#istextfile) — tells whether the content of a file is text, whatever its format (**returns a `bool`**).
- [`isWebVttFile`](#iswebvttfile) — tells whether a file is a WebVTT, the subtitles of a video (**returns a `bool`**).
- [`isLockedDocument`](#islockeddocument) — tells whether an office document opens with a password (**returns a `bool`**).
- [`getSoundMimeType`](#getsoundmimetype) — recognizes a sound in an MP4 or a WebM without pictures (**returns a type or `null`**).
- [`normalizeMimeType`](#normalizemimetype) — brings a type name back to the reference name of its format (`audio/x-wav` → `audio/wav`).
- [`validateMimeType`](#validatemimetype) — checks that a file's MIME is in an allowed list (**throws** otherwise).
- [`hasMimeType`](#hasmimetype) — tests whether a file's MIME matches a list (**returns a `bool`**, partial match).
- [`getImageMimeType`](#getimagemimetype) — resolves and validates an image's MIME with format/MIME mapping.
- [`matchesMimeType`](#matchesmimetype) — compares an already detected type to a list, wildcards included (`image/*`).

> 💡 These functions rely on the PHP **`ext-fileinfo`** extension (required by `oihana/php-files`). For the typed MIME catalogue, see [enums.md](../enums.md) (`FileMimeType`, `ImageMimeType`, `AudioMimeType`, `VideoMimeType`).

---

## `getMimeType`

```php
getMimeType( string $file ) : ?string
```

Low-level primitive that detects a file's MIME via `finfo` and returns the raw string (`text/plain`, `application/zip`, …) **without any normalisation**.

The function **never throws**: it returns `null` when the path is not a file or when detection fails (including an empty result). How to react (a boolean, a `'unknown'` fallback label, …) is left to the caller.

```php
use function oihana\files\getMimeType;

getMimeType( '/uploads/notes.txt'   ) ; // 'text/plain'
getMimeType( '/uploads/archive.zip' ) ; // 'application/zip'
getMimeType( '/uploads/missing'     ) ; // null
getMimeType( '/uploads'             ) ; // null (directory)
```

> 💡 This is the shared building block behind [`hasMimeType`](#hasmimetype), [`getImageMimeType`](#getimagemimetype),
> [`tarFileInfo`](../archive/untar.md) and [`zipFileInfo`](../archive/unzip.md), which enrich it with a whitelist,
> a format→MIME mapping or an `'unknown'` fallback.

---

## `isTextFile`

```php
isTextFile( string $file ) : bool
```

Tells whether the content of a file is **text**, whatever its format: a note, a CSV, a script, a page. `finfo` reads
the encoding of the content, and reports `binary` for what is not text.

```php
use function oihana\files\isTextFile;

isTextFile( '/uploads/notes.md'  ) ; // true
isTextFile( '/uploads/logo.svg'  ) ; // true — an image, written in text
isTextFile( '/uploads/photo.jpg' ) ; // false
isTextFile( '/uploads/missing'   ) ; // false
```

**What it is for.** `getMimeType()` is often wrong about a text: a Markdown that holds an example of code may be read as
`application/javascript` or `text/html`. `isTextFile()` answers another, safer question: is there only text in this
file?

Good to know:

- ASCII, UTF-8, UTF-16 with its byte order mark and the older encodings (Latin-1, Windows-1252) are text;
- an RTF, an SVG and some PDF files are written in text: the answer is `true`. To know the format, use
  [`getMimeType`](#getmimetype);
- an empty file has no encoding: the answer is `false`;
- only the start of the file is read (64 KiB, measured with PHP 8.4). A text followed by binary bytes further on is
  still told a text.

---

## `isWebVttFile`

```php
isWebVttFile( string $file ) : bool
```

Tells whether a file is a **WebVTT**, the format of subtitles browsers read.

```php
use function oihana\files\isWebVttFile;

isWebVttFile( '/uploads/film.fr.vtt' ) ; // true
isWebVttFile( '/uploads/film.fr.srt' ) ; // false
isWebVttFile( '/uploads/film.mp4'    ) ; // false
isWebVttFile( '/uploads/missing'     ) ; // false
```

The function checks three things, whatever the name of the file:

- it starts with the word `WEBVTT`;
- it is written in UTF-8, the only encoding of the format;
- it holds at least one text with its times (`00:01.000 --> 00:04.000`).

Good to know:

- the function does not validate each subtitle: the player skips those in error;
- a SubRip (`.srt`) is not a WebVTT: the answer is `false`;
- a file that starts as a WebVTT is read whole, in memory. Check its size first when it comes from outside;
- the function never throws: a missing or unreadable file gives `false`.

---

## `isLockedDocument`

```php
isLockedDocument( string $file ) : bool
```

Tells whether an office document asks for a **password** to open. No program can then read its content, and an antivirus
may call it clean without having looked into it.

```php
use function oihana\files\isLockedDocument;

isLockedDocument( '/uploads/prices.xlsx' ) ; // true  — it opens with a password
isLockedDocument( '/uploads/letter.docx' ) ; // false
isLockedDocument( '/uploads/missing'     ) ; // false
```

The function knows the Word, Excel and PowerPoint documents, recent and older, and the OpenDocument ones.

Good to know:

- a PDF or an archive with a password gives `false`. For an archive, use
  [`isOpaqueArchive`](../archive/README.md#isopaquearchive);
- an older Office document (`.doc`, `.xls`, `.ppt`) is read whole, in memory;
- the function never throws: a missing or unreadable file gives `false`.

---

## `getSoundMimeType`

```php
getSoundMimeType( string $file ) : ?string
```

Returns the type of **sound** of an MP4 or of a WebM that holds no picture: `audio/mp4` or `audio/webm`. For any other
file, the answer is `null`.

```php
use function oihana\files\getSoundMimeType;

getSoundMimeType( '/uploads/note.mp4'  ) ; // 'audio/mp4'  — a voice, that finfo says video/mp4
getSoundMimeType( '/uploads/note.webm' ) ; // 'audio/webm' — a voice, that finfo says video/webm
getSoundMimeType( '/uploads/film.mp4'  ) ; // null
getSoundMimeType( '/uploads/song.mp3'  ) ; // null — finfo reports audio/mpeg
```

**What it is for.** MP4 and WebM are containers: the same format holds a film, or a voice alone. `finfo` reads the start
of the file only, and reports `video/mp4` or `video/webm` for a voice recorded in a browser. `getSoundMimeType()` reads
the list of the tracks: at least one track of sound and no track of pictures is a sound.

Good to know:

- a file `finfo` already says to be a sound (MP3, OGG, M4A) gives `null`: [`getMimeType`](#getmimetype) is enough;
- a file that is cut or damaged, whose tracks cannot be read, gives `null`: nothing is guessed;
- the cover of an album is not a track of pictures: the file is still a sound;
- a MOV that holds sound only gives `null`: `finfo` says `video/quicktime`, and it is not read;
- only the description of the tracks is read, never the film: the size of the file does not count.

To keep the type of `finfo` when the file is not a sound:

```php
$mimeType = getSoundMimeType( $file ) ?? getMimeType( $file ) ;
```

The tracks can be read alone too, with `tracks\readMp4Tracks( $stream )` and `tracks\readWebmTracks( $stream )`: each gives
the list of the tracks in their order ([`TrackType`](../enums.md#tracktype)), or `null` when the file cannot be read.

---

## `normalizeMimeType`

```php
normalizeMimeType( string $mimeType ) : string
```

Brings a type name back to the **reference name of its format**: lower-cased, parameters dropped
(`audio/wav; codecs=1` → `audio/wav`), then an alias of the
[`MimeTypeAlias::ALIASES`](../enums.md#mimetypealias) table replaced by the name the catalogue uses. A name
the table does not list comes back cleaned, unchanged otherwise.

**Why.** A format often carries several names: `finfo` reports `audio/x-wav` for a WAV where the
catalogue knows `audio/wav`, `text/xml` for an XML document where it knows `application/xml`, and `text/rtf` for an
RTF where it knows `application/rtf`. Read as
different strings, the same file got no extension (`FileMimeType::getExtension()`) and was **refused** by
`validateMimeType()` against a list naming the format the other way.

```php
use function oihana\files\normalizeMimeType;

normalizeMimeType( 'audio/x-wav'             ) ; // 'audio/wav'
normalizeMimeType( 'Text/XML; charset=utf-8' ) ; // 'application/xml'
normalizeMimeType( 'audio/x-m4a'             ) ; // 'audio/mp4'
normalizeMimeType( 'image/png'               ) ; // 'image/png'
```

Each alias names **the same format** as its reference name: normalizing never lets one format pass for
another. `audio/webm`, a sound alone in a WebM, therefore stays `audio/webm`: it is another type than `video/webm`, and
[`getSoundMimeType`](#getsoundmimetype) tells which of the two a file holds.

---

## `validateMimeType`

```php
validateMimeType( string $file , array $allowedMimeTypes ) : void
```

Checks that the **file's MIME** (detected via `mime_content_type()`) is in the provided list. Throws `FileException` otherwise.

### Detection

Uses native `mime_content_type()`, which relies on `libmagic`'s *magic* database via `ext-fileinfo`. Detection is based on **actual content** (first bytes) — a `.txt` renamed `.pdf` is detected as `text/plain`.

### List normalisation

The `$allowedMimeTypes` parameter accepts:

- a flat list: `['image/png', 'image/jpeg']`;
- a list of lists (useful for grouping): `[['image/png', 'image/jpeg'], ['application/pdf']]`.

Nested lists are flattened via `array_merge`, then all values are **lowercased** and de-duplicated.

### Comparison

The detected type **and** every type of the list are brought back to the reference name of their format
([`normalizeMimeType`](#normalizemimetype)), then compared strictly. `['audio/wav']` therefore accepts a
WAV that `finfo` reports as `audio/x-wav`, and `['audio/x-wav']` one reported as `audio/wav`: only the
format counts. Another format is still refused — an image never passes for a script. The error message
quotes the type **as `finfo` reported it**.

A voice recorded in a browser is a sound: `['audio/webm']` and `['audio/mp4']` accept it, though `finfo` reports a video,
and refuse a film ([`getSoundMimeType`](#getsoundmimetype)).

> ⚠️ A list that allows `video/webm` or `video/mp4` accepts this voice too, since it is the type `finfo` reports.

**No wildcards** (`image/*` is not supported — list types explicitly).

### Examples

```php
use function oihana\files\validateMimeType;
use oihana\files\exceptions\FileException;

// 1. Simple validation
validateMimeType( '/upload/doc.pdf' , [ 'application/pdf' ] ) ;
// OK if the file really is a PDF

validateMimeType( '/upload/doc.pdf' , [ 'image/png' , 'image/jpeg' ] ) ;
// FileException: Invalid MIME type for file ".../doc.pdf".
// Expected one of [image/png, image/jpeg], but got "application/pdf".

// 2. Group acceptance
validateMimeType( '/upload/photo.jpg' , [
    [ 'image/png' , 'image/jpeg' , 'image/webp' ] ,
    [ 'application/pdf' ] ,
]) ;
// OK for PNG, JPEG, WEBP and PDF

// 3. With typed ImageMimeType
use oihana\files\enums\ImageMimeType;

validateMimeType( $uploadedFile , [
    ImageMimeType::JPG ,
    ImageMimeType::PNG ,
    ImageMimeType::WEBP ,
]) ;
```

### Possible errors

| Case                                       | Exception | Message |
|--------------------------------------------|-----------|---------|
| `mime_content_type()` returns `false`      | `FileException` | "Unable to determine MIME type for file ..." |
| MIME not in the list                       | `FileException` | "Invalid MIME type for file ... Expected one of [...], but got ..." |

> 💡 **Typical use case**: user upload validation. Combine with `assertFile` which can take an `$expectedMimeTypes` parameter directly (see [assertions.md](assertions.md#assertfile)).
>
> ```php
> assertFile( $uploadedPath , [ ImageMimeType::JPG , ImageMimeType::PNG ] ) ;
> // One line: exists + readable + MIME allowed
> ```

---

## `hasMimeType`

```php
hasMimeType( string $filePath , string|array $mimeTypes ) : bool
```

Tests whether a file's MIME (detected via `finfo`) **contains** one of the given strings. Unlike `validateMimeType`, this function **returns a `bool`** (does not throw) and performs a **partial match** (`str_contains`).

| Aspect | `hasMimeType` | `validateMimeType` |
|---|---|---|
| Return | `bool` | `void` (throws) |
| Detection | `finfo_*` | `mime_content_type` |
| Comparison | **partial** (`str_contains`) | exact (`in_array`) |
| Missing file | `false` | `FileException` |

Detection is delegated to [`getMimeType`](#getmimetype). `$mimeTypes` accepts a **single string or an array** (normalised via `oihana\core\arrays\toArray`). The partial match accepts suffixed MIME types (e.g. `application/zip; charset=binary`).

```php
use function oihana\files\hasMimeType;

// Single string
hasMimeType( '/uploads/archive.zip' , 'application/zip' ) ;        // true
// List
hasMimeType( '/uploads/notes.txt'   , [ 'application/zip' ] ) ;    // false
// MIME fragment (partial match)
hasMimeType( '/uploads/notes.txt'   , [ 'text/' ] ) ;             // true (text/plain)
// Missing file
hasMimeType( '/uploads/missing.bin' , [ 'text/plain' ] ) ;        // false
```

> 💡 This is the shared building block behind [`hasTarMimeType`](../archive/untar.md#hastarmimetype) and [`hasZipMimeType`](../archive/unzip.md#haszipmimetype), which call it with their default MIME lists.

---

## `getImageMimeType`

```php
getImageMimeType(
    string  $file ,
    ?string $format = null ,
    array   $allowedFormats = [ /* defaults below */ ]
) : string
```

**Resolves and validates** an image's MIME, with an optional **expected-format → MIME** mapping.

### Default mapping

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

### Return logic

1. **`$format` is provided AND present in `$allowedFormats`**:
   - If the file's actual MIME contains the expected MIME → returns the **canonical MIME** (`ImageMimeType::*`).
   - Otherwise → returns the **actual** detected MIME.

2. **`$format` is null or absent from the mapping**:
   - Returns the **actual** detected MIME.

> 💡 The function thus allows:
>
> - **canonicalising** a MIME (e.g., detected `image/x-png` → return `image/png` if `'png'` is the expected format);
> - falling back gracefully when the actual MIME does not match the expected one (instead of throwing).

### Technical detection

Delegates detection to [`getMimeType`](#getmimetype) (`finfo_open(FILEINFO_MIME_TYPE)` + `finfo_file()`) — functional equivalent of `mime_content_type()` but more configurable.

Calls [`assertFile`](assertions.md#assertfile) upstream — throws `FileException` if the file does not exist or is not readable.

### Examples

```php
use function oihana\files\images\getImageMimeType;
use oihana\files\enums\ImageFormat;
use oihana\files\enums\ImageMimeType;

// Without format: returns the detected MIME
echo getImageMimeType( '/path/to/image.png' ) ;
// → 'image/png'

// With format: canonicalisation
echo getImageMimeType( '/path/to/image.jpg' , 'jpg' ) ;
// → 'image/jpeg'  (canonicalised via JPG mapping)

// With ImageFormat enum
echo getImageMimeType( $path , ImageFormat::WEBP ) ;
// → 'image/webp'

// Custom mapping (restrict accepted formats)
echo getImageMimeType( $path , 'png' , [
    ImageFormat::PNG  => ImageMimeType::PNG ,
    ImageFormat::JPEG => ImageMimeType::JPEG ,
]) ;
// Implicitly refuses other formats — if the file is WEBP, returns the actual MIME ('image/webp')
```

### Use case: upload pipeline

```php
use function oihana\files\images\getImageMimeType;
use function oihana\files\validateMimeType;
use oihana\files\enums\ImageMimeType;

function handleUpload( string $uploadPath , string $declaredFormat ) {
    $mime = getImageMimeType( $uploadPath , $declaredFormat ) ;

    // Verify the canonical MIME against a strict whitelist
    validateMimeType( $uploadPath , [
        ImageMimeType::JPG ,
        ImageMimeType::PNG ,
        ImageMimeType::WEBP ,
    ]) ;

    // At this point, we have a canonical MIME and an accepted file
    // ...
}
```

---

## `matchesMimeType`

```php
matchesMimeType( string $mimeType , array $accepted , array $neverByWildcard = [ ImageMimeType::SVG ] ) : bool
```

Compares an **already detected** type with a list of accepted types, where a type may end with a wildcard:
`image/webp` is accepted by `image/*`. It reads no file: the type comes from [`getMimeType`](#getmimetype), never from
what a client declares nor from an extension. Both sides go through [`normalizeMimeType`](#normalizemimetype):
parameters dropped, aliases brought back to the reference name.

**A wildcard never accepts the types of `$neverByWildcard`** — SVG by default, an image that may carry a script. A
list that wants SVG names `image/svg+xml` in full.

```php
use function oihana\files\matchesMimeType ;

matchesMimeType( 'image/webp'    , [ 'image/*' ] ) ;                   // true
matchesMimeType( 'audio/x-wav'   , [ 'audio/wav' ] ) ;                 // true  : an alias
matchesMimeType( 'image/svg+xml' , [ 'image/*' ] ) ;                   // false : never by a wildcard
matchesMimeType( 'image/svg+xml' , [ 'image/*' , 'image/svg+xml' ] ) ; // true  : named in full
matchesMimeType( 'text/html'     , [ 'image/*' , 'application/pdf' ] ) ; // false
```

Difference with `validateMimeType`: the latter reads the file and throws; `matchesMimeType` compares names,
understands wildcards and returns a boolean — the caller chooses its error.

---

## Quick comparison

| Function             | MIME detection      | Whitelist | Format→MIME mapping | Throws |
|----------------------|---------------------|-----------|---------------------|---|
| `getMimeType`        | `finfo_*` | No | No | Never (`?string`) |
| `isTextFile`         | — (the encoding, by `finfo_*`) | No | No | Never (`bool`) |
| `isWebVttFile`       | — (the content of the file) | No | No | Never (`bool`) |
| `isLockedDocument`   | — (the structure of the document) | No | No | Never (`bool`) |
| `getSoundMimeType`   | `getMimeType`, then the tracks | No | No | Never (`?string`) |
| `normalizeMimeType`  | — (a type name) | No | Alias → reference name | Never (`string`) |
| `validateMimeType`   | `mime_content_type`, then `getSoundMimeType` | Yes (mandatory, normalized names) | No | If not in list |
| `hasMimeType`        | `getMimeType` | Yes (partial match) | No | Never (`bool`) |
| `getImageMimeType`   | `getMimeType` | Indirect (via `$allowedFormats`) | Yes | If file does not exist |
| `matchesMimeType`    | — (an already detected type) | Yes (wildcards `image/*`, without SVG) | Alias → reference name | Never (`bool`) |
| `assertFile`         | Delegates to `validateMimeType` (3rd arg) | Yes (optional) | No | If validation fails |

---

## See also

- [Assertions](assertions.md#assertfile) — `assertFile` with built-in MIME validation.
- [Enums](../enums.md) — `FileMimeType` (full catalogue), `MimeTypeAlias` (the other names of a format), `ImageMimeType`, `AudioMimeType`, `VideoMimeType`, `ImageFormat`.
- [Exceptions](../exceptions.md) — `FileException`.
- [Overview](README.md).
