# Enums catalogue

`oihana/php-files` exposes **19 enum classes** (typed constants) + **3 MIME traits** under `oihana\files\enums\`. They are **constant classes**, not native PHP `enum` types — they use (but `MimeTypeAlias`, a plain table) the [`ConstantsTrait`](getting-started/dependencies.md#oihanaphp-reflect) which exposes `enum()`, `getAll()`, etc.

> 💡 Why constant classes rather than PHP 8.1 `enum`? Native `enum` does not allow **inheritance** or **composite constants** (arrays). Constant classes enable e.g. `FileMimeType::AI = ['application/postscript', 'application/illustrator']` (multiple MIME) — impossible with a native `enum`.

## Overview by category

| Category | Classes |
|---|---|
| **MIME types** | [`FileMimeType`](#filemimetype), [`MimeTypeAlias`](#mimetypealias), [`ImageMimeType`](#imagemimetype), [`AudioMimeType`](#audiomimetype), [`VideoMimeType`](#videomimetype), [`TrackType`](#tracktype) |
| **File extensions** | [`FileExtension`](#fileextension), [`TarExtension`](#tarextension) |
| **Formats & compression** | [`CompressionType`](#compressiontype), [`ImageFormat`](#imageformat), [`ImageColor`](#imagecolor), [`ImageFit`](#imagefit), [`ImageProfile`](#imageprofile), [`SvgThreat`](#svgthreat), [`FileSizeUnit`](#filesizeunit) |
| **Options (array keys)** | [`FindFilesOption`](#findfilesoption), [`FindFileOption`](#findfileoption), [`MakeFileOption`](#makefileoption), [`MakeDirectoryOption`](#makedirectoryoption), [`RecursiveFilePathsOption`](#recursivefilepathsoption), [`TarOption`](#taroption), [`WriteImageOption`](#writeimageoption), [`ZipOption`](#zipoption) |
| **Modes / domain enums** | [`FindMode`](#findmode) |
| **Structured results (keys)** | [`OwnershipInfo`](#ownershipinfo), [`TarInfo`](#tarinfo), [`ZipInfo`](#zipinfo) |
| **Internal state** | [`CanonicalizeBuffer`](#canonicalizebuffer) |
| **Reusable traits** | [`ImageMimeTypeTrait`, `AudioMimeTypeTrait`, `VideoMimeTypeTrait`](#mime-traits) |

---

## MIME types

### `FileMimeType`

**Main catalogue** of MIME types — **90 constants** covering documents, images, audio, video, archives, specialised formats (`cbor`, `cose`, `cose.enc`).

Includes **composite** types (constant = array) for formats that may match multiple MIMEs: e.g. `FileMimeType::AI = ['application/postscript', 'application/illustrator']`.

```php
use oihana\files\enums\FileMimeType;

FileMimeType::PDF  ;  // 'application/pdf'
FileMimeType::JSON ;  // 'application/json'
FileMimeType::CBOR ;  // 'application/cbor'

// Multi-MIME
FileMimeType::AI ;   // ['application/postscript', 'application/illustrator']
```

Utility methods (inherited from `ConstantsTrait`): `getAll()`, `enum()`, etc.

`FileMimeType::getExtension( $mimeType )` returns the extension of a type, or the sorted list when the
format has several (`image/jpeg` → `['.jpeg', '.jpg']`, `text/markdown` → `['.markdown', '.md']`). The type is normalized first
([`normalizeMimeType`](files/mime.md#normalizemimetype)): case and parameters do not count, and an alias
finds the extension of its format (`audio/x-wav` → `.wav`, `text/xml` → `.xml`).
`application/octet-stream` — what `finfo` reports for a content it does not recognize — returns `null`: no
extension can be told from it, though `.app`, `.db`, `.enc` and `.tar.gz.enc`, which have no type of their
own, are declared with it (`getFromExtension( '.db' )` still returns `application/octet-stream`).

### `MimeTypeAlias`

The **other names** of a format, each mapped to the name `FileMimeType` uses — the table
[`normalizeMimeType`](files/mime.md#normalizemimetype) reads. It is not a constant of `FileMimeType`: every
constant of a class using `ConstantsTrait` is read as a type.

| Alias | Reference name | Origin |
|---|---|---|
| `audio/x-wav` | `audio/wav` | reported by `finfo` (measured, PHP 8.4) |
| `audio/x-hx-aac-adts` | `audio/aac` | reported by `finfo` (measured) |
| `audio/x-m4a` | `audio/mp4` | reported by `finfo` for an M4A of Apple (measured) |
| `text/rtf` | `application/rtf` | reported by `finfo` (measured) |
| `text/xml` | `application/xml` | reported by `finfo` (measured) |
| `video/x-m4v` | `video/mp4` | reported by `finfo` for an M4V of Apple (measured) |
| `audio/wave`, `audio/vnd.wave` | `audio/wav` | older names |
| `audio/x-aac` | `audio/aac` | older name |
| `audio/x-flac` | `audio/flac` | older name |
| `image/x-ms-bmp` | `image/bmp` | older name |
| `application/x-gzip` | `application/gzip` | older name |

`MimeTypeAlias::UNKNOWN_BINARY` is `application/octet-stream`, the type of an unrecognized content.
`MimeTypeAlias::BINARY_ENCODING` is `binary`, the encoding `finfo` reports for a content that is not text:
[`isTextFile`](files/mime.md#istextfile) reads it.
`MimeTypeAlias::SAME_EXTENSION` maps two **different** types that share an extension: `audio/webm`, a sound in a WebM, is
saved as `.webm`, as `video/webm` is. The extension `.webm`, alone, tells the video.

### `ImageMimeType`

**14 constants** for images: `AVIF`, `BMP`, `CUR`, `GIF`, `HEIC`, `HEIF`, `ICO`, `JPEG`, `JPG`, `PNG`, `SVG`, `TIF`, `TIFF`, `WEBP`.

Delegates its constants to the [`ImageMimeTypeTrait`](#mime-traits) — lets any custom enum class inherit them.

```php
ImageMimeType::JPG  ;  // 'image/jpeg'
ImageMimeType::SVG  ;  // 'image/svg+xml'
ImageMimeType::AVIF ;  // 'image/avif'
```

### `AudioMimeType`

**8 constants**: `AAC`, `FLAC`, `M4A`, `MP3`, `OGG`, `WAV`, `WEBM_AUDIO`, `WMA`. Via [`AudioMimeTypeTrait`](#mime-traits).

### `VideoMimeType`

**10 constants**: covers MP4, WebM, AVI, MKV, MOV, etc. Via [`VideoMimeTypeTrait`](#mime-traits).

### `TrackType`

**3 contents** of a track of an MP4 or of a WebM — `audio` (sound), `video` (pictures), `other` (subtitles, chapters…).
Used by [`getSoundMimeType`](files/mime.md#getsoundmimetype).

### MIME traits

The **3 traits** (`AudioMimeTypeTrait`, `ImageMimeTypeTrait`, `VideoMimeTypeTrait`) decouple constant declarations from the choice of class. Enables **composition**:

```php
class MediaMimeType
{
    use ConstantsTrait , AudioMimeTypeTrait , VideoMimeTypeTrait ;
}

MediaMimeType::MP3 ; // 'audio/mpeg'
MediaMimeType::MP4 ; // 'video/mp4'
```

---

## File extensions

### `FileExtension`

**91 constants** — the largest class. Covers all standard extensions (images, audio, video, documents, archives, source code) **with the leading dot**:

```php
FileExtension::PNG    ;  // '.png'
FileExtension::TAR_GZ ;  // '.tar.gz'
FileExtension::CBOR   ;  // '.cbor'
FileExtension::COSE   ;  // '.cose'
FileExtension::ENCRYPTED ; // '.enc'
```

#### Utility methods

| Method | Role |
|---|---|
| `getFromMimeType( string $mimeType ): array\|string\|null` | Extension(s) matching a given MIME. |
| `getMimeType( string $extension ): string\|array\|null` | MIME matching an extension (inverse). |
| `getMultiplePartExtensions( ?array $customs = [] ): array` | List of compound extensions (`.tar.gz`, `.blade.php`...). Used by [`getBaseFileName`](files/system.md#getbasefilename) and [`getFileExtension`](files/system.md#getfileextension). |
| `resetCaches(): void` | Clears internal caches (extension ↔ MIME mappings). |

### `TarExtension`

**12 constants** specific to tar archives:

```
.tar, .tar.gz, .tar.bz2, .tar.xz, .tar.lz, .tar.lzo, .tar.lzma, .tar.zst, .tar.Z, .tbz2, .txz, .tgz
```

#### Utility methods

| Method | Role |
|---|---|
| `getExtensionForCompression( string $compression ): string` | Returns the full extension for a compression type (`gzip` → `.tar.gz`). Throws `UnsupportedCompressionException`. |
| `getCompressionExtension( string $compression ): string` | Returns only the compression suffix (`gzip` → `.gz`). |

---

## Formats & compression

### `CompressionType`

**8 constants** + 3 utility methods:

| Constant | Value |
|---|---|
| `NONE` | `'none'` |
| `GZIP` | `'gzip'` |
| `BZIP2` | `'bzip2'` |
| `ZIP` | `'zip'` |
| `LZ4` | `'lz4'` |
| `LZMA` | `'lzma'` |
| `XZ` | `'xz'` |
| `ZSTD` | `'zstd'` |

> ⚠ The 8 constants are **format names**, not the list of what this library writes. [`tar`](archive/tar.md) / [`untar`](archive/untar.md) accept `NONE`, `GZIP`, `BZIP2`, and since 1.5.0 `XZ` and `ZSTD` — those two **only where there is a GNU tar and their program**, so the answer depends on the host: [`tarWritableCompressions()`](archive/tar-engine.md#the-engine-functions) gives it. `LZMA` and `LZ4` are never written (`xz` superseded the first, GNU tar has no flag for the second). The [`zip`](archive/zip.md) / [`unzip`](archive/unzip.md) functions accept **`ZIP`** (DEFLATE) and **`NONE`** (STORE). Any other value throws `UnsupportedCompressionException`.

> 💡 `getFastCompressionTypes()` and `getHighRatioCompressionTypes()` sort formats by property, and say nothing about what `tar()` can produce: `LZ4` is in the first and is written by nobody here.

| Method | Returns |
|---|---|
| `getDefault()` | `'gzip'` |
| `getFastCompressionTypes()` | `[NONE, LZ4, ZSTD]` |
| `getHighRatioCompressionTypes()` | `[LZMA, XZ, BZIP2]` |

### `ImageFormat`

**14 image formats** **without MIME prefix** (just the extension without dot) — `avif`, `bmp`, `cur`, `gif`, `heic`, `heif`, `ico`, `jpeg`, `jpg`, `png`, `svg`, `tif`, `tiff`, `webp`.

Used as a **key** in format → MIME mappings, notably by [`getImageMimeType`](files/mime.md#getimagemimetype).

### `ImageColor`

**4 color names** Imagick understands — `black`, `red`, `transparent`, `white`. E.g. the transparent background
[`orientImage`](images/README.md#orientimage) leaves when it turns an image.

### `ImageFit`

**2 ways** to fit an image into a box — `contain` (the whole image, made smaller) and `cover` (the box filled, the
image cut around its center). Used by [`fitImage`](images/README.md#fitimage) and
[`fitDimensions`](images/README.md#fitdimensions).

### `ImageProfile`

**4 blocks of data** an image can carry beside its pixels, named as Imagick names them — `exif` (the camera, the
date, often the position), `icc` (the color profile), `iptc` (caption, author), `xmp` (extended data, which can
repeat the position). Used by [`stripImageMetadata`](images/README.md#stripimagemetadata).

### `SvgThreat`

**8 reasons** to refuse a SVG — `doctype`, `event`, `externalReference`, `foreignContent`, `processingInstruction`,
`script`, `scriptAddress`, `unreadable`. Returned by [`getSvgThreats`](images/README.md#getsvgthreats), which describes
each.

### `ExifDirectory`, `ExifTag`, `ExifType`, `IptcTag`, `CompassPoint`

The names of what [`readImageData`](images/README.md#readimagedata) reads and
[`buildExifProfile`](images/README.md#buildexifprofile) and [`buildIptcBlock`](images/README.md#buildiptcblock) write:

- `ExifDirectory` — the **3 directories** of an EXIF block, as [`readExifProfile`](images/README.md#readexifprofile)
  names them: `main`, `exif` (the photo), `gps` (the position);
- `ExifTag` — the **16 entry numbers** read (`MAKE` = `0x010F`, `GPS_LATITUDE` = `0x0002`…); a number holds only in
  its directory;
- `ExifType` — the **8 types** of value of an entry (`ASCII`, `SHORT`, `RATIONAL`…) and `SIZES`, the bytes of each;
- `IptcTag` — the **5 IPTC tags**, named as `iptcparse()` names them: `1#090` (character set), `2#025` (keywords),
  `2#080` (author), `2#116` (copyright), `2#120` (caption); and `UTF8`, the value announcing UTF-8;
- `CompassPoint` — the **4 sides** of a coordinate: `N`, `S`, `E`, `W`.

### `FileSizeUnit`

**6 binary unit symbols** (base 1024), smallest to largest — `B`, `KB`, `MB`, `GB`, `TB`, `PB`.

| Method | Returns |
|---|---|
| `ordered()` | `[B, KB, MB, GB, TB, PB]` (index = power of 1024) |

Used by [`formatFileSize`](files/system.md#formatfilesize) to render a byte count as a human-readable string.

---

## Options (array keys)

These classes define the **keys accepted** by functions taking an options array. Convention: **singular** class name ending in `Option` (capitalised).

### `FindFilesOption`

8 keys for [`findFiles`](files/discovery.md#findfiles): `FILTER`, `FOLLOW_LINKS`, `INCLUDE_DOTS`, `MODE`, `ORDER`, `PATTERN`, `RECURSIVE`, `SORT`.

### `FindFileOption`

> ⚠ **Deprecated (1.2.0)** — use [`FindFilesOption`](#findfilesoption). This is a **compatibility alias**: its 8 constants mirror `FindFilesOption`'s directly (values guaranteed identical). It will be removed in a future major release.

### `MakeFileOption`

9 keys for [`makeFile`](files/creation.md#makefile): `APPEND`, `CONTENT`, `FILE`, `FORCE`, `GROUP`, `LOCK`, `OVERWRITE`, `OWNER`, `PERMISSIONS`.

> ⚠ Not to be confused with [`MakeFileOptions`](options/make-file-options.md#makefileoptions) (plural, DTO class).

### `MakeDirectoryOption`

5 keys for [`makeDirectory`](files/creation.md#makedirectory): `GROUP`, `OWNER`, `PATH`, `PERMISSIONS`, `RECURSIVE`.

### `RecursiveFilePathsOption`

4 keys for [`recursiveFilePaths`](files/discovery.md#recursivefilepaths): `EXCLUDES`, `EXTENSIONS`, `MAX_DEPTH`, `SORTABLE`.

### `TarOption`

6 keys for [`tar`](archive/tar.md#tar) / [`tarDirectory`](archive/tar.md#tardirectory) / [`untar`](archive/untar.md#untar): `DRY_RUN`, `EXCLUDE`, `FILTER`, `KEEP_PERMISSIONS`, `OVERWRITE`, `METADATA`.

### `WriteImageOption`

5 keys for [`writeImage`](images/README.md#writeimage): `FORMAT`, `KEEP_COLOR_PROFILE`, `PERMISSIONS`, `QUALITY`,
`STRIP` — and their defaults `DEFAULT_FORMAT` (`webp`), `DEFAULT_PERMISSIONS` (`0644`), `DEFAULT_QUALITY` (`80`).

### `ZipOption`

9 keys for [`zip`](archive/zip.md#zip) / [`zipDirectory`](archive/zip.md#zipdirectory) / [`unzip`](archive/unzip.md#unzip):

| Constant | Value | Used by |
|---|---|---|
| `COMPRESSION` | `'compression'` | `zip`, `zipDirectory` (DEFLATE / STORE) |
| `DRY_RUN` | `'dryRun'` | `unzip` |
| `EXCLUDE` | `'exclude'` | `zipDirectory` |
| `FILTER` | `'filter'` | `zipDirectory` |
| `KEEP_PERMISSIONS` | `'keepPermissions'` | `unzip` |
| `MAX_ENTRIES` | `'maxEntries'` | `unzip` (bomb guard) |
| `MAX_SIZE` | `'maxSize'` | `unzip` (bomb guard) |
| `METADATA` | `'metadata'` | `zipDirectory` |
| `OVERWRITE` | `'overwrite'` | `unzip` |

---

## Modes / domain enums

### `FindMode`

3 modes for [`findFiles`](files/discovery.md#findfiles):

| Constant | Value | Effect |
|---|---|---|
| `BOTH` | `'both'` | Files + directories |
| `FILES` | `'files'` | Files only (default) |
| `DIRS` | `'dirs'` | Directories only |

---

## Structured results (keys)

These classes define the **keys of arrays returned** by some functions.

### `OwnershipInfo`

4 keys of the array returned by [`getOwnershipInfos`](files/system.md#getownershipinfos) — `GROUP`, `GID`, `OWNER`, `UID`.

> ⚠ Not to be confused with [`OwnershipInfos`](options/make-file-options.md#ownershipinfos) (plural, DTO class).

### `TarInfo`

6 keys of the array returned by [`tarFileInfo`](archive/tar.md#tarfileinfo): `COMPRESSION`, `EXTENSION`, `FILE_COUNT`, `IS_VALID`, `TOTAL_SIZE`, `MIME_TYPE`.

### `ZipInfo`

6 keys of the array returned by [`zipFileInfo`](archive/zip.md#zipfileinfo): `COMPRESSION`, `EXTENSION`, `FILE_COUNT`, `IS_VALID`, `TOTAL_SIZE`, `MIME_TYPE`.

---

## Internal state

### `CanonicalizeBuffer`

**Static LRU buffer** used by [`canonicalizePath`](path/joining-and-normalizing.md#canonicalizepath) to memoise already-canonicalised paths.

| Constant / property | Value | Role |
|---|---|---|
| `CLEANUP_THRESHOLD` | `1250` | Cleanup trigger threshold. |
| `CLEANUP_SIZE` | `1000` | Target size after cleanup (the 1000 most recent are kept). |
| `$buffer` (static array) | `[]` | Map `path → canonical`. |
| `$bufferSize` (static int) | `0` | Counter. |

> 💡 You can **inspect or wipe** this buffer for debug: `CanonicalizeBuffer::$buffer = []`. Useful in tests for deterministic measurements.

---

## Naming conventions

Recap of the two recurring traps:

| `Singular` (keys class) | `Plural` (DTO class extending `Options`) |
|---|---|
| `oihana\files\enums\MakeFileOption` | `oihana\files\options\MakeFileOptions` |
| `oihana\files\enums\OwnershipInfo` | `oihana\files\options\OwnershipInfos` |

→ The first are **string constants** (keys of an associative array). The second are **typed objects** with public properties.

## See also

- [Options pattern](options/README.md) — the abstract `Options` class used by plural DTOs.
- [Concrete options](options/make-file-options.md) — `MakeFileOptions` and `OwnershipInfos`.
- [Exceptions](exceptions.md) — `UnsupportedCompressionException` thrown by `TarExtension::*` and `CompressionType` beyond gzip/bzip2/none.
- [Tips](tips.md) — pitfalls and conventions.
- [English TOC](README.md).
