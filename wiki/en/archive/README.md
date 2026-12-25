# Archives — `oihana\files\archive`

The `oihana\files\archive` namespace bundles two symmetric toolkits of standalone functions:

- **`oihana\files\archive\tar`** — **tar** archives (with or without `gzip` / `bzip2` compression), built **and extracted** by the system **GNU tar** where there is one, and by native **`PharData`** (`ext-phar`) otherwise. See [how a tar archive gets built, and extracted](tar-engine.md).
- **`oihana\files\archive\zip`** — **zip** archives, built on native **`ZipArchive`** (`ext-zip`), but for [`ZipStream`](zip.md#zipstream), which writes it by itself as it is read.

One function depends on neither: [`isOpaqueArchive`](#isopaquearchive) tells whether an archive received may escape an antivirus.

Both APIs are deliberately **parallel**: `zip`/`unzip` mirror `tar`/`untar`, `zipDirectory` mirrors `tarDirectory`, and so on.

## Catalogue

| Category | tar (GNU tar, else `PharData`) | zip (`ZipArchive`) |
|---|---|---|
| **Creation** | [`tar`](tar.md#tar), [`tarDirectory`](tar.md#tardirectory), [`tarBinary`](tar-engine.md) | [`zip`](zip.md#zip), [`zipDirectory`](zip.md#zipdirectory), [`ZipStream`](zip.md#zipstream) |
| **Extraction** | [`untar`](untar.md#untar) | [`unzip`](unzip.md#unzip) |
| **Inspection** | [`tarFileInfo`](tar.md#tarfileinfo), [`tarIsCompressed`](tar.md#tariscompressed), [`tarExcludesPath`](tar.md#tarexcludespath) | [`zipFileInfo`](zip.md#zipfileinfo) |
| **Copy** | [`tarCopyScript`, `tarCopyOutcome`, `tarCopyMovedLine`](tar.md#copying-a-directory-through-two-tar) | — |
| **Validation** | [`assertTar`](untar.md#asserttar), [`hasTarExtension`](untar.md#hastarextension), [`hasTarMimeType`](untar.md#hastarmimetype), [`validateTarStructure`](untar.md#validatetarstructure) | [`assertZip`](unzip.md#assertzip), [`hasZipExtension`](unzip.md#haszipextension), [`hasZipMimeType`](unzip.md#haszipmimetype), [`validateZipStructure`](unzip.md#validatezipstructure) |

> ℹ️ There is no `zipIsCompressed`: a zip is a container whose compression is decided **per entry** (DEFLATE or STORE), so a global "compressed or not" notion is meaningless.

## Supported formats

| Format       | Recognised extensions          | Compression       | Backend |
|--------------|--------------------------------|-------------------|---------|
| **tar**      | `.tar`                        | none              | GNU tar, else `PharData` |
| **tar.gz**   | `.tar.gz`, `.tgz`             | gzip (`ext-zlib`) | GNU tar, else `PharData` |
| **tar.bz2**  | `.tar.bz2`, `.tbz2`           | bzip2 (`ext-bz2`) | GNU tar, else `PharData` |
| **tar.xz**   | `.tar.xz`, `.txz`              | xz (`xz` program) | **GNU tar only** |
| **tar.zst**  | `.tar.zst`                     | zstd (`zstd` program) | **GNU tar only** |
| **zip**      | `.zip`                         | DEFLATE or STORE (per entry) | `ZipArchive` (`ext-zip`) |

The [`CompressionType`](../enums.md#compressiontype) enum lists the canonical values. `xz` and `zstd` exist only through the system `tar`: `PharData` compresses through PHP extensions, and PHP has none for either. A `.tar.zst` written on a server is therefore **unreadable** on a host with no GNU tar, and `untar` says so instead of letting `Phar` speak about a format nobody mentioned.

## `isOpaqueArchive`

```php
isOpaqueArchive( string $file , int $maxLevels = 5 , int $maxEntries = 10_000 , int $maxBytes = 100 * 1024 ** 2 ) : bool
```

Tells whether a file is an archive that another program may **skip without a word**, or holds one.

**What it is for.** An antivirus calls clean what it could not open. ClamAV, for one, says nothing of a zip compressed by
a method it does not know. Before its answer is believed, one must know whether it could read everything.

```php
use function oihana\files\archive\isOpaqueArchive;

isOpaqueArchive( '/uploads/plans.zip'  ) ; // false — made by a usual tool
isOpaqueArchive( '/uploads/lzma.zip'   ) ; // true
isOpaqueArchive( '/uploads/report.pdf' ) ; // false — not an archive
```

The answer is `true` for:

- a zip with a file neither compressed by DEFLATE nor stored as it is: LZMA, PPMd, Deflate64…;
- a zip that does not open, or whose two lists of files contradict each other;
- a zip with a file that asks for a password, or that cannot be read;
- a RAR or a 7z;
- a zip that holds one of these archives, at any depth;
- a zip too deep or too large to be looked into as a whole.

| Parameter | What it limits |
|---|---|
| `$maxLevels` | How many archives may hold one another, the file included. A chart in a Word document holds a workbook: two levels. |
| `$maxEntries` | The number of files looked at, all the archives together. |
| `$maxBytes` | The size of the inner archives once unfolded, all together. They are written in the temporary directory of the system, then removed. |

Good to know:

- an archive is known by its first bytes, never by its name;
- the recent Office and OpenDocument files are zip archives: they are looked into as such;
- a tar, a gzip or a disk image gives `false`: the function knows only the zip, the RAR and the 7z;
- an Office document protected by a password is not a zip:
  [`isLockedDocument`](../files/mime.md#islockeddocument) tells it;
- the function never throws. In doubt, it returns `true`; when the path is not a file, `false`.

## Shared principles

1. **No subprocess, with one measured exception.** `zip` goes through `ZipArchive`, and so did `tar` through `PharData` — portable, scriptable, testable, at the cost of size limits. For tar that cost turned out to be prohibitive: 311.8 seconds against 2.1 on the same 96 MB tree, and an outright refusal of any filename past 100 bytes. So **tar creation** uses the system GNU tar when one is there, and falls back to `PharData` everywhere else, producing the same archives either way. **Extraction** followed in 1.5.0, for a different reason: decompressing with `PharData` has it rewrite the archive, so the 100-byte limit applied to reading as well — the library could no longer read back some of the archives it had just written. Inspection, validation and all of `zip` are still pure PHP. See [how a tar archive gets built, and extracted](tar-engine.md).
2. **Empty directories preserved.** Both `tar` and `zip` preserve empty sub-directories via `addEmptyDir`.
3. **Extraction safety.** `untar` and `unzip` detect **path traversal** (`..`) attempts — *Zip Slip* / *Tar Slip* protection. `unzip` adds **bomb guards** (`maxEntries`, `maxSize`).
4. **Multi-level validation.** Extension (fast) → MIME via `finfo` → structure (parse).

## Typical use case

```php
use function oihana\files\archive\zip\{ zipDirectory , unzip , zipFileInfo } ;
use oihana\files\enums\ZipOption;

// 1. Create an archive from a directory
$archive = zipDirectory( '/var/www/site' , null , '/backups/site.zip' ) ;

// 2. Inspect it
$info = zipFileInfo( $archive ) ;
echo "Files: {$info['fileCount']}, size: {$info['totalSize']} bytes" ;

// 3. Extract elsewhere, with bomb guards
unzip( $archive , '/tmp/restored' , [
    ZipOption::MAX_SIZE => 200 * 1024 * 1024 ,
]) ;
```

## ⚠ Known limits

- **Large archives** (> a few GB): `ZipArchive`, and `PharData` where it is still the engine, load indexes in memory. Creating a tar no longer has that ceiling where a GNU tar is available — [check which engine is in place](tar-engine.md#asking-which-engine-is-in-place).
- **Symlinks (tar)**: `PharData` recreates the symlink, not the target.
- **`validateTarStructure`** does not support compressed tars (decompress first).
- **Windows permissions (zip)**: a zip without `OPSYS_UNIX` attributes has no mode to restore — `unzip(..., keepPermissions: true)` then leaves the default mode.

## See also

- [Create a tar](tar.md) · [Extract a tar](untar.md)
- [Create a zip](zip.md) · [Extract a zip](unzip.md)
- [Enumerations](../enums.md) — `CompressionType`, `TarExtension`, `TarOption`, `TarInfo`, `ZipOption`, `ZipInfo`.
- [Exceptions](../exceptions.md) — `UnsupportedCompressionException`, `FileException`, `DirectoryException`.
- [Phar](../phar/README.md) — Phar helpers used internally by tar.
- [EN index](../README.md).
