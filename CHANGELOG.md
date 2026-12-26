# Oihana PHP Files OpenSource library - Change Log

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/) and this project adheres to [Semantic Versioning](http://semver.org/).

## [Unreleased]

### 🚨 BREAKING

- `getImageMimeType()` lives in `oihana\files\images`, beside the other functions of its folder: it had no
  namespace, so it was a global function, and the PHPDoc of `getMimeType()` already named it
  `images\getImageMimeType()`. A caller imports it with `use function oihana\files\images\getImageMimeType;`.
- `FileMimeType::getExtension( 'text/markdown' )` returns the list `['.markdown', '.md']`, where it returned `'.md'`:
  the format has two extensions, as JPEG has. A caller that wants one name for a new file chooses `.md` itself.
- `audio/webm` is a type of its own, no longer another name of `video/webm`: `normalizeMimeType( 'audio/webm' )` returns
  `'audio/webm'`. A list that names only `audio/webm` refuses the `video/webm` that `finfo` reports in
  `matchesMimeType()`; a caller gives it the type `getSoundMimeType()` tells. In `validateMimeType()` such a list
  still accepts a voice, and now refuses a film.

### Added

- `writeFileAtomic()` takes the pieces of a content — a list of texts, or a generator — as well as a text: a content larger
  than the memory, as a `ZipStream`, is written one piece after the other. When the pieces stop on an exception, the
  previous file stays as it was. While it is written, the temporary file is read by its owner only. Wiki:
  `files/creation.md`, `archive/zip.md`.
- `getSvgDimensions()`, in `oihana\files\images`: the width and the height of a SVG, as its file tells them — the attributes
  `width` and `height` of its root when both are in pixels, else its `viewBox`. A SVG is drawn at any size: they give its
  shape, to keep it a place before it is shown. `null` when the file tells nothing. Wiki: `images/README.md`.
- `readSvg()`, in `oihana\files\images`: a SVG read as a browser reads it, or `null` when the file is not one.
  `getSvgThreats()` and `getSvgDimensions()` read their file with it. Wiki: `images/README.md`.
- `getSvgThreats()`, in `oihana\files\images`: what makes a SVG unsafe to keep or to show. A SVG is a text a browser may
  run; the function reads it as a browser does, with a XML parser, and returns every reason found, each once: a script,
  an attribute `on…`, a page inside the image (`foreignObject`, an element of HTML), an address that runs code
  (`javascript:`, also spelt with character references or given by an animation), an address that leaves the file
  (`href`, `url(…)`, `@import`), a processing instruction, a `DOCTYPE` that declares something — where an entity hides
  code —, or a file that is not a SVG. The file is never changed. Wiki: `images/README.md`.
- `SvgThreat`: the eight reasons `getSvgThreats()` returns.
- `ext-dom` and `ext-libxml` are required: `readSvg()` reads a SVG with them.
- `isWebVttFile()`: whether a file is a WebVTT, the subtitles a browser shows over a video. It starts with the word
  `WEBVTT`, is written in UTF-8, and holds at least one text with its times. `finfo` reports `text/vtt`
  for a file in another encoding too. Wiki: `files/mime.md`.
- `FileMimeType::VTT` and `FileExtension::VTT`, `text/vtt` and `.vtt`: neither gave the other.
- `isOpaqueArchive()`, in `oihana\files\archive`: whether a file is an archive another program may skip without a word,
  or holds one. An antivirus calls clean a zip compressed by a method it does not know; the function tells such a zip,
  at any depth, and also a RAR, a 7z, a zip with a password, one that contradicts itself, and one too large to be looked
  into. Wiki: `archive/README.md`.
- `isLockedDocument()`: whether a Word, Excel, PowerPoint or OpenDocument file opens with a password, recent or older.
  Wiki: `files/mime.md`.
- `getSoundMimeType()`: the type of sound of an MP4 or of a WebM that holds no picture, `audio/mp4` or `audio/webm`.
  `finfo` reports `video/mp4` or `video/webm` for a voice recorded in a browser, because both are containers; the
  function reads the tracks. It gives `null` for a film, and for a file whose tracks cannot be read. Only their
  description is read, whatever the size of the file. Wiki: `files/mime.md`.
- `oihana\files\tracks`: `readMp4Tracks()` and `readWebmTracks()` give what each track of a stream holds (`TrackType`:
  sound, pictures, or neither), or `null` when the file is cut or damaged; `readBigEndian()` and `readEbmlNumber()`
  read their numbers.
- `FileMimeType::WEBM_AUDIO`, `audio/webm`: `getExtension()` gives it `.webm`, by the table
  `MimeTypeAlias::SAME_EXTENSION`; the extension `.webm` still tells `video/webm`.
- Two names `finfo` reports are read as their format: `audio/x-m4a` as `audio/mp4`, and `video/x-m4v` as `video/mp4`.
  A list that names `audio/mp4` refused an M4A of Apple.
- `validateMimeType()` accepts a voice recorded in a browser when the list names its type of sound.
- `isTextFile()`: whether the content of a file is text, whatever its format, from the encoding `finfo` reads. A
  Markdown that holds an example of code is often reported as a script or a page: the type `finfo` gives does not tell
  such a file from an image or an archive, its encoding does. An RTF, an SVG and some PDF files are text too, and only
  the start of the file is read. `MimeTypeAlias::BINARY_ENCODING` names what `finfo` reports for the rest. Wiki:
  `files/mime.md`.
- `FileExtension::MARKDOWN` and `FileMimeType::MARKDOWN`: `.markdown`, the other extension of a Markdown, tells
  `text/markdown` as `.md` does — it told nothing.
- **A zip archive made while it is read**, in `oihana\files\archive\zip`: `ZipStream` gives an archive piece by
  piece, never written on the disk nor held in memory, where `zip()` writes it whole in a file. An entry has the name
  given and its content comes from any stream — a file, a `Storage` —, stored and not compressed, so that `size()` is
  known before the first byte. A content made only when its turn comes may leave its size out: `size()` is then `null`,
  and the archive starts without waiting for it. A name that would leave the extraction directory is refused, and a
  content that is not the size said, or changes while it is read, stops the archive. 4 GB and 65,534 entries at most (no
  ZIP64). Wiki: `archive/zip.md` (« ZipStream »).
- **Fitting an image into a box**, in `oihana\files\images`: `fitImage()` makes the whole image smaller until it
  holds in the box, its proportions kept (`ImageFit::CONTAIN`, the default), or fills the box and cuts the image
  around its center (`ImageFit::COVER`) — never making an image larger, by the Lanczos filter. `fitDimensions()` is
  its arithmetic alone : the size of the fitted image without the image, so that a list of copies tells their sizes
  without opening a file. `imageHasAlpha()` tells whether an image has transparency — a pixel that is not fully
  opaque, not merely an alpha channel —, which the format of a copy hangs on. The enumeration `ImageFit` names the
  two fits. Wiki: `images/` (`fitImage`, `fitDimensions`, `imageHasAlpha`) and `enums.md`.
- **What a photo tells of itself**, in `oihana\files\images`: `readImageData()` reads the position (latitude,
  longitude, altitude), the date of the shot (ISO 8601, with its offset when the camera wrote it), the camera, the
  author, the copyright, the caption, the keywords and the orientation, from the EXIF and IPTC blocks of an image —
  only pinged, the pixels need not be decoded. It returns an `ImageData` (`hasLocation()`, `isTurned()`). The
  position comes whole or not at all; the author, the copyright and the caption are taken from the IPTC first, which
  keeps the accents the EXIF loses; a text that is not UTF-8 is read as Latin-1. `readExifProfile()` reads an EXIF
  block byte by byte — its main, photo and GPS directories, in both byte orders —, where the properties of Imagick
  lose a byte (an altitude below the sea reads as one above) and every character beyond ASCII; a damaged entry is left
  out, never an error. `exifDegrees()` and `exifDateTime()` turn an EXIF coordinate and date into decimal degrees and
  ISO 8601. The enumerations `ExifDirectory`, `ExifTag`, `ExifType`, `IptcTag` and `CompassPoint` name what is read.
  Wiki: `images/` (« The data of the photo ») and `enums.md`.
- **Writing the data of a photo**, the other half: PHP reads an EXIF block but writes none, and puts an IPTC block in
  a JPEG without making it. `buildExifProfile()` writes the block `readExifProfile()` reads back — its main, photo and
  GPS directories, in either byte order, the places of the directories written by itself, 65 533 bytes at most (a
  JPEG segment) — from `ExifEntry` values (`text()`, `numbers()`, `fractions()`), each checked when made so that no
  block is written false. `buildIptcBlock()` writes an IPTC block for `iptcembed()`, announcing UTF-8 so that accents
  are read back. Put by `Imagick::profileImage()`, an EXIF block is kept in JPEG, PNG, WebP and HEIC, but for the
  orientation, which Imagick writes over. `IptcTag` gains `CODED_CHARACTER_SET` and `UTF8`. Wiki: `images/`
  (« Writing the data of a photo »).
- **A storage of files by their hash**, in `oihana\files\storage`: the `Storage` interface (`put`, `has`, `open`,
  `size`, `path`, `delete`) and its first driver, `DiskStorage`. The key is the SHA-256 hash of the content, filed by
  `hashPath()` under two levels of directories (`ab/cd/abcd…`), without any extension and without any name coming
  from a client. A file is stored whole or not at all — copied into a hidden file, then linked under its key — and a
  stored content is never written over, even by two processes storing the same file at once. The rights are set by
  `chmod`, whatever the `umask`: `2770` for a directory (the setgid bit keeps the group of the root), `0440` for a
  file. Its errors are a `StorageException`, child of `FileException`. Wiki: `storage/`.
- `StorageInventory`, an interface beside `Storage`: `keys()` gives every key kept, one at a time (a generator),
  `modified()` when a content was stored, `freeBytes()` and `totalBytes()` the room of its medium — what a check of a
  storage needs: files no record holds, a disk filling up. Beside `Storage` and not inside it, so that a driver which
  cannot list or measure itself still is a storage. `DiskStorage` implements it: `keys()` walks its two levels of
  directories in the order of the hashes and skips what is not filed under its hash (a store in progress, a file put
  by hand).
- `matchesMimeType()`: a detected type against a list of accepted types, where `image/*` accepts any image —
  `validateMimeType()` knows no wildcard. A wildcard never accepts SVG, which may carry a script: a list names
  `image/svg+xml` in full to take it.
- `images\getImageDimensions()`: the width and the height of an image, upright (an EXIF orientation from 5 to 8
  swaps them), read without decoding the pixels — an image too large is refused before anything decodes it.
- **The copy of an image**, in `oihana\files\images`: `orientImage()` turns an image upright as its camera
  meant it (the eight EXIF orientations, written with operations every version of `imagick` knows);
  `stripImageMetadata()` removes its hidden data — position, camera, date — and keeps its color profile, so
  the colors do not change; `writeImage()` writes it as WebP (or another format, a quality from 1 to 100)
  through `writeFileAtomic()`, never half written, and removes the hidden data unless asked not to. The
  image given is left untouched. Their options are in `WriteImageOption`.
- `ext-imagick` is suggested, not required: an application that does not touch images does not install it.
  The tests need it (`require-dev`, like `ext-bz2`): they never skip, a skip failing the suite. The continuous
  integration installs it.
- `ImageProfile` (`EXIF`, `ICC`, `IPTC`, `XMP`) and `ImageColor` (`BLACK`, `RED`, `TRANSPARENT`, `WHITE`): the
  names Imagick expects, used by the functions of the images instead of strings.
- Static analysis: `composer phpstan` holds `src/` at level `max` (`phpstan.neon`). The 242 errors present when it
  was set up are frozen in `phpstan-baseline.neon` (`composer phpstan:baseline` regenerates it), so only a new
  error fails it. The folder of the images has none: `getImageMimeType()` declares the type of its formats.

### Fixed

- `writeFileAtomic()` left its temporary file behind when the disk was full: it is removed, as the PHPDoc says.
- An RTF is known under the type `finfo` reports for it, `text/rtf`: `MimeTypeAlias` brings it back to
  `application/rtf`, the name of `FileMimeType::RTF`. `validateMimeType()` and `matchesMimeType()` refused every RTF
  against a list naming `application/rtf`, and `FileMimeType::getExtension( 'text/rtf' )` found no extension.

## [1.7.0] - 2026-12-11

Helpers an application wrote for itself, taken in where every program can use them, and each held
to the tool it stands for.

- **A TOML document edited as text**: `escapeTomlString()`, `setTomlValue()`, `removeTomlValue()`
  and `tomlValueEnd()`. A configuration copied and changed keeps its alignment, its comments and
  its order, and a key is only ever written or removed inside its own table: the same name recurs
  across tables, and a change that did not stop at its table overwrote unrelated credentials.
- **A copy through two `tar`**: `tarCopyScript()`, `tarCopyOutcome()`, `tarCopyMovedLine()` and
  `tarExcludesPath()`. What is excluded is never read, a file that moved while it was read is
  named instead of failing the whole copy, and anything else tar said fails it, with its words.
- **Directories**: `treePaths()`, `containsFile()`, `assertRemovableDirectory()` and
  `makePrivateTemporaryDirectory()`, which refuses the empty path that would hand back the system
  temporary directory itself.
- **A checksum beside its file**, written and read as `sha256sum` does: `checksumLine()` and
  `readChecksumLine()`.

Two changes a caller can see. `unzip()` refuses a corrupt entry, which it wrote as whole, on
libzip 1.11 as on 1.7. `Options::getOptions()` writes a string value between single quotes,
through `formatOptionValue()`: between double quotes the shell expanded `$` and ran what stood
between backquotes. A caller comparing the generated line with double quotes sees single quotes.

MINOR rather than PATCH: the release adds fifteen functions. The quoting change ships in it rather
than waiting for a major, as 1.6.0's refusals did: what it changes is a command line the shell
could rewrite. It needs `escapeShellArgument()` of `oihana/php-core`, on its `main` branch, which
this package requires as `dev-main`, as it did for 1.6.0.

The tests run on PHPUnit 13.

### Added

- `toml\escapeTomlString()` — escapes a value for a TOML basic string: `\` and `"`, the control
  characters with a shorthand, and `\uXXXX` for the others and DEL. A test reads the result back
  with the TOML parser.
- `toml\removeTomlValue()` — removes a key from a TOML document **inside one table only**, as
  `setTomlValue()` writes one: the whole value goes, whatever its type and however many lines it
  spans (an array over several lines, a multi-line string, an inline table), and nothing else
  moves. A key that is not there leaves the document as it is; a comment above the key stays.
- `toml\tomlValueEnd()` — the line where a TOML value ends: brackets and braces counted outside
  strings, `#` ending a line, multi-line strings followed to their close. `removeTomlValue()` uses
  it to remove a whole value, and to step over the others, so a line inside one that reads as a
  header (`[client]` in a multi-line string) is not taken for one.
- `toml\setTomlValue()` — writes a string value into a TOML document **inside one table only**,
  editing the text rather than decoding and re-encoding it: the alignment, the trailing comment and
  the line endings stay. The same key name recurs across tables (`host`, `pass`), and a replacement
  that did not stop at its table overwrote unrelated credentials. A missing key is added at the
  end of its table, a missing table at the end of the document.
- `treePaths()` — every path under a directory, files, directories and links, relative to a root.
  Links are listed and never followed; an unreadable sub-directory is listed without its content,
  and the walk goes on past it.
- `containsFile()` — whether a directory holds a file at any depth, where `hasFiles()` only looks
  at the first level. A link counts; a directory that cannot be read is taken to hold one, since
  it cannot be shown to be empty.
- `archive\tar\tarExcludesPath()` — whether GNU tar's `--exclude` patterns leave a path out of an
  archive: unanchored, leading directory, and `*` crossing `/`, as tar reads them by default. A
  test holds it to GNU tar itself when it is installed.
- `assertRemovableDirectory()` — refuses, with a `DirectoryException`, a path that is not safe to
  delete recursively: empty, relative, holding `.` or `..`, or fewer than `$minDepth` segments
  (3 by default) from the root.
- `makePrivateTemporaryDirectory()` — a working directory in mode `0700`, applied again when the
  directory is already there, under the system temporary directory or another base. **An empty
  path is refused**: `makeTemporaryDirectory( null )` returns the temporary directory itself, and
  a caller deleting what it was handed would delete the whole of it. That return is now said in
  the documentation of `makeTemporaryDirectory()`, which does not change.
- `archive\tar\tarCopyScript()` — the bash script that copies part of a directory into another
  through `tar -cf - | tar -xf -`, so that what is excluded is never read. It keeps the two exit
  codes apart, which `set -o pipefail` would merge: it exits with the code of the reading tar (0,
  1 when files moved while it read them, 2), or 3 when the writing tar failed — a full disk. It
  runs under `LC_ALL=C`, so tar reports in English on any machine.
- `archive\tar\tarCopyOutcome()` — what such a copy amounts to. Code 1 stands when **every** line
  tar wrote is one of its three messages for a file that moved while it was read (changed,
  removed before being read, shrunk), and those files are named; any other line fails the copy,
  with what tar said as the reason. A copy taken from a directory in use is never a frozen
  picture of it, and failing it for a log written to during the copy loses the whole copy.
- `archive\tar\tarCopyMovedLine()` — the sentence that names those files, for a terminal, a log
  or a mail: « 2 files changed while content was copied, and were copied as found: a, b ». A
  limit names that many at most and says how many it left out, so a cache folder that keeps
  changing does not make a message of a thousand lines; the count is always of every file. No
  file, no sentence: an empty list gives an empty string.
- `checksumLine()` — the line that records a file's checksum, as `sha256sum` writes it: the hash
  in lowercase, two spaces, the name, a line feed. `sha256sum -c` checks it beside the file,
  without PHP; a test holds it to `sha256sum` (or `shasum` on macOS) when it is installed.
- `readChecksumLine()` — reads that line back, for one file: the hash, lowercase, or null. The
  hash must have the length of the algorithm's, `sha256` by default as in `fileChecksum()`; the
  binary mode of `sha256sum` (` *name`) is read too. Only a line naming this file counts, so a
  checksum file copied beside the wrong file does not vouch for it.
- `options\formatOptionValue()` — writes the value of a command-line option: a string between
  single quotes by `escapeShellArgument()` of `oihana/php-core`, a number, `false` or `null` bare,
  anything else as its JSON between single quotes.

### Changed

- **PHPUnit 13** for the tests (`^13.5`, 13.5.2 today), from 12.5. `phpunit.xml` follows the 13.5
  schema, and `cacheResult` becomes `recordTestRunHistory`, the name PHPUnit 13 deprecates the
  former for. The 1302 tests pass, without a warning; the wiki says PHPUnit 13.
- `Options::getOptions()` writes a string value between single quotes, `--title 'Café'`, where it
  wrote it between double quotes with `json_encode()`, `--title "Caf\u00e9"`. Inside double quotes
  the shell still expands `$` and runs what stands between backquotes: a value such as
  `` a$HOME`id` `` reached the program as the home directory and the output of `id`, and `id` ran
  with the rights of the account that launched the line. Every accented letter arrived as the six
  characters `\u00e9`. Each value now reaches the program exactly as it was set. Numbers, `false`
  and flags are written as before. A caller that compared the generated line with double quotes,
  in a test for instance, sees single quotes. Requires `escapeShellArgument()`, added to
  `oihana/php-core`.

### Fixed

- `unzip()` no longer writes a corrupt entry as if it were whole. libzip does not check an entry
  against its CRC when it reads it: a damaged deflated stream comes back as whatever inflated before
  the damage — 2 bytes of 840, measured — and an altered stored entry comes back altered, at the
  right length. Neither raises anything, so `unzip()` wrote what it was given and returned `true`.
  1.6.0 measured this and documented it as known; it is fixed here, since the catalogue already
  records the CRC each entry was written with and the content is already in memory when it is
  checked. The comparison is on the checksum alone: a stored entry with one byte altered keeps its
  size, so only the checksum can tell.
  Which layer sees the corruption depends on libzip, and both are handled: libzip 1.11 reads a
  corrupt entry without a word, and the checksum catches it; libzip 1.7 (Ubuntu 24.04) refuses to
  read it, says why only in a PHP warning — `Cannot read entry: CRC error` — and leaves the
  archive's status at « No error ». That warning is now silenced and read, so a corrupt entry is
  reported the same on both, and any other refusal carries what libzip said instead of nothing.
  The two tests that hold this failed on the CI until then: they had only been run against 1.11.

## [1.6.0] - 2026-10-30

A symbolic link is a thing in its own right, and most of this library treated it as whatever it
pointed at. The 1.5.2 release closed three of those; this one closes the rest and makes the rule
the same everywhere: **a link is acted on, never followed, and reading what it points at is asked
for explicitly.**

What that cost, function by function: `deleteDirectory()` stopped in the middle of a tree,
`copyFilteredFiles()` wrote the host's absolute paths into the destination it was mirroring,
`zip()` died on a link pointing at nothing, `tar()` turned a linked directory into an empty one
when PharData wrote, `unzip()` and `untar()` restored a link whose target led out of the
destination, and `untar()` flattened links into empty files when PharData read. Each of them is
loud now, and each refusal names the path that caused it.

Two of those refusals can be lifted, for an archive the caller answers for:
`ZipOption::ALLOW_UNSAFE_LINKS` and `TarOption::ALLOW_UNSAFE_LINKS`. Neither lifts a refusal that
is about a missing capability rather than about trust — PharData can neither write nor restore a
link, and no option makes it able to.

Found along the way and fixed here: `deleteTemporaryDirectory()` deleted outside the temporary
directory, `untarEntries()` reported the name of a hard link with its target glued to it, and six
writes across four functions failed in silence while their callers were told everything had gone
well.

### Added

- `tarLinkEntries()`, in `oihana\files\archive\tar`, reads a tar archive's headers and returns the
  link entries it holds, with their targets. `PharData` is the only reader this library has where
  there is no GNU tar, and it cannot see a link: the entry comes back from its iterator as a regular
  file of size 0, `isLink()` answers `false`, and `extractTo()` writes an empty file in its place.
  The headers are plain, fixed and documented, so they are read instead — including GNU long names
  and the `path`/`linkpath` records of a pax header, since either can carry a name or a target too
  long for the 100-byte fields. A compressed archive is read through its stream wrapper, which is
  the only moment its links still exist: `PharData::decompress()` rewrites the archive and erases
  them on the way.

- `TarOption::ALLOW_UNSAFE_LINKS`, default `false`, lifts the refusal of a link whose target is
  absolute or escapes the output directory, for an archive the caller answers for. It does not lift
  the other refusal: an archive read by `PharData` is refused whenever it holds a link at all, since
  that is a missing capability rather than a question of trust.

- `realpathParent()`, in `oihana\files\path`, resolves a path's parent and leaves its last segment
  as it stands. `realpath()` answers for the whole path, which is too much when the last segment is
  the thing being judged: a link would be replaced by what it points at, and a path that does not
  exist would answer `false`. Resolving everything above the last segment closes the linked
  ancestor, and keeping the last segment verbatim lets a link be judged by where it sits.
  `deleteTemporaryDirectory()` is its first caller.

### Fixed

- Six writes whose failure went unreported now report it. Each was a call whose return value was
  discarded, so the surrounding function carried on and answered success:

  - `copyFilteredFiles()` — `copy()`. A file that could not be copied left the function returning
    `true` for a destination missing one of its files.
  - `copyFilteredFilesWithMetadata()` — `file_put_contents()` for `.metadata.json`. The staging
    directory then passed for complete, and the archive was built believing it carried metadata
    nobody had written.
  - `unzip()` — `ZipArchive::getFromIndex()`. An entry libzip cannot read answers `false`, which
    written out gives an empty file: an AES-encrypted archive read without its password came out
    as a tree of empty files, reported as a success.
  - `unzip()` — `file_put_contents()` for the extracted file. A full disk, or a target that is
    already a directory, left the extraction reporting success for a file it had not written.
  - `tar()` — the two `rename()` calls that move the archive into place on the PharData path.
    `tar()` returned the path of an archive that was never moved there.

  The sixth call, `chmod()` in `preservePharFilePermissions()`, is deliberately best-effort and is
  left as it is: a mode that cannot be applied is not a reason to fail an extraction that worked.

  Worth stating since it was measured and is *not* fixed: libzip does not verify an entry's CRC on
  read, so a corrupt entry comes back as truncated content rather than as `false`. The guard above
  catches what libzip reports as a failure, not a silent truncation.

- `untar()` no longer extracts a link whose target leaves the output directory, and no longer
  flattens one when `PharData` reads the archive. Both are the counterpart of what `unzip()` and
  `tar()` were given earlier in this release, and neither existed: `untarAssertExtractable()`
  checked entry **names** for `..` and nothing looked at a link's **target**, which is the one
  entry whose content is itself a path. An archive holding `link -> /etc` extracted that link
  without a word; GNU tar then refuses to write *through* a link it extracted, so the traversal
  itself was blocked by the program rather than by this library, and nothing covered the `PharData`
  path at all. An absolute target, and one that escapes once resolved from the link's own directory,
  are now refused before anything is written, with the entry and its target named.

  Where the listing is not being made anyway, an uncompressed archive's headers are read instead —
  a pass over 512-byte blocks, no subprocess and no second decompression — so the guard costs
  nothing in the common case.

  `PharData` cannot restore a link, so an archive holding one is refused outright when it is the
  reader. That refusal is decided on the compressed archive's headers, before `decompress()`
  rewrites it: the `.tar` it produces no longer holds the link, so scanning after it sees nothing.

- `untarEntries()` reports the name of a hard link alone. A link's line carries its target after the
  name, and the separator depends on the kind — `" -> "` for a symbolic link, `" link to "` for a
  hard one. Only the arrow was looked for, so the name of a hard link came back as the whole line:
  `"z-hard.txt link to a-real.txt"`. Every guard that reads a name, and the list a dry run returns,
  carried it.

- `TarOption`'s documentation described another class. Its class docblock was titled `FileExtension`
  and announced "mode options to use in the findFiles function"; `OVERWRITE` said "Overwrite the
  archive", where it governs whether an existing **target** may be overwritten during extraction;
  `METADATA` sat out of alphabetical order. The keys serve two functions — `untar()` reads five of
  them and `tarDirectory()` the other three — and nothing said which was which. Each constant now
  names the function that reads it.

- `tar()` no longer flattens a symbolic link when PharData writes the archive. The engine is chosen
  before anything is written: the system GNU tar when there is one to trust, PharData otherwise —
  and PharData has no way to write a link entry, since Phar exposes no `addSymlink` and the ustar
  type flag is out of reach of its API. It stored something else in its place:

      linked-dir/   size=0    type=directory      the content it pointed at, nowhere
      linked-file   size=13   type=regular file    the target's bytes, read outside the tree
      dangling      phar error: unable to open file

  The same tree therefore produced one archive through the binary, which keeps links, and another
  through PharData, which does not — the kind of difference that only shows up on another machine.
  The tree is now read for links before anything is written, and a link is refused with a message
  naming it and the three ways out: install GNU tar, archive the paths one at a time so it can be
  used, or use `zip()`, which stores links since 2b03fd7.

  PharData writes whenever there is no GNU tar — a Mac without one, since `bsdtar` does not
  qualify — for a compression it cannot run, and whenever the paths asked for span more than one
  parent directory. That last one fires on any host, GNU tar installed or not: a link archived on
  its own is kept, and the same link archived alongside a path from another parent is refused.

- `deleteTemporaryDirectory()` no longer deletes outside the temporary directory. Its only guard
  was `realpath( $directory ) === realpath( sys_get_temp_dir() )` — "not the temporary directory
  itself" — and nothing checked that the path was *inside* it. `getTemporaryDirectory()` hands back
  an absolute path as it stands and joins a relative one without resolving it, so both forms went
  straight through:

      deleteTemporaryDirectory( '/some/tree/outside/the/temp/dir' ) ;   // returned true, deleted it
      deleteTemporaryDirectory( '../../../../../elsewhere' ) ;          // returned true, deleted it

  Measured on 2026-10-30, each on a disposable tree: both were removed with their contents, by a
  function the wiki introduces as the safe wrapper whose guards exist "to avoid accidentally wiping
  things outside the temp". A path that is not inside the temporary directory is now refused with
  `false`, as the temporary directory itself already was.

  The check is made on what the filesystem resolves rather than on the string, through the new
  `realpathParent()`: the parent is resolved and the last segment is not. Resolving the parent
  closes the linked ancestor — a link sitting in the temporary directory cannot be used to reach
  through it — and leaving the last segment closes nothing while keeping something worth keeping: a
  link in the temporary directory is removed on its own, its target untouched. A purely lexical
  check would also have failed on macOS, where `/var` is a link to `/private/var`, so the string and
  the resolved path never match.

### Added

- `unzip()` takes an `allowUnsafeLinks` option, `ZipOption::ALLOW_UNSAFE_LINKS`, default `false`.
  It lifts the two refusals 1.5.2 introduced — a symbolic link whose target is absolute, and one
  whose target escapes the destination — and nothing else. Without it, an archive this library
  writes faithfully could not be read back: `zip()` stores a link's target as it was written, so a
  backup of a tree whose `uploads` is an absolute link produced an archive `unzip()` refused to
  restore, which is the shape most sites have. The refusal now names the option, so the way out is
  in the message rather than in the source.

  What the option opens is worth stating plainly: once such a link stands in the destination, the
  entries written after it can reach through it, outside — an entry named `link/passwd` is inside
  the destination by its name and elsewhere on disk. It is for an archive the caller answers for.
  A link with no target at all stays refused either way, since that is malformed rather than
  untrusted.

## [1.5.2] - 2026-10-30

A symbolic link is a thing in its own right, and three functions of this library treated it as
whatever it pointed at. `deleteDirectory()` stopped in the middle of a tree, `copyFilteredFiles()`
wrote the host's absolute paths into the destination it was mirroring, and `zip()` died on a link
pointing at nothing. The rule is now the same everywhere: a link is acted on, never followed, and
reading what it points at is asked for explicitly.

### Added

- `unzip()` restores symbolic links. An entry whose stored Unix mode carries the link type bits —
  what `zip()` now writes for every link — is recreated with `symlink()`, its content read as the
  target. A link is the one entry whose content is itself a path, so the Zip Slip guard, which reads
  entry names, does not cover it: a link to `/etc` or to `../..` would hand every entry written
  after it a way out of the destination. A target that is absolute, or that escapes the destination
  once resolved from the link's own directory, is refused with a `FileException`. `keepPermissions`
  leaves links alone, since `chmod()` follows a link and would change its target's permissions.

- `copyFilteredFiles()` takes a `followLinks` parameter (default `false`), on the model of
  `findFiles()`. Left alone, a symbolic link is reproduced as a link, with the target it was written
  with, and the target is never read. Passed `true`, the links are read instead: a linked directory
  is walked and a linked file copied, as if the link were the thing it points at. A link pointing at
  a directory that holds it is refused with a `DirectoryException` naming the link, since the walk
  would not end; two links pointing at each other's branch are still not detected, the same caveat
  as `findFiles()`.

### Fixed

- `zip()` no longer dies on a symbolic link, and stores links as links. `getRealPath()` answers
  `false` for a link pointing at nothing, and `ZipArchive::addFile()` refuses `false` with

      ValueError: ZipArchive::addFile(): Argument #1 ($filepath) must not be empty

  a `ValueError` no caller could catch as a `FileException`: archiving a tree holding one broken
  link stopped the program. The two links that did work were not stored either — a linked directory
  became an empty directory entry and the content it pointed at was lost without a word, while a
  linked file became a regular entry holding its target's bytes, read from outside the archived
  tree. A link is now stored as a link, the target it was written with as the entry's content and
  the Unix type bits in its external attributes, the way `tar()` already kept them, and its target
  is never read. `isLink()` is tested before `isDir()`, as in `deleteDirectory()`.

  A path passed directly in `$paths` is still resolved, so archiving a link on its own archives what
  it points at. An absolute target is stored faithfully but `unzip()` refuses to recreate it, since
  it leaves the extraction directory; an archive whose links are relative to the tree round-trips
  without reservation.

- `copyFilteredFiles()` no longer writes the host's absolute paths into the destination. The
  relative path of an entry was cut from `getRealPath()`, which for a link resolves outside the
  source directory, so the prefix did not match and the "relative" path became the target's whole
  absolute path. A source holding one link to a directory and one link to a file produced this:

      /private/var/folders/nq/lv9f7jcn4gq_pfc7nrsk928c0000gn/T/repro-3b3d15/outside/
      /private/var/folders/nq/lv9f7jcn4gq_pfc7nrsk928c0000gn/T/repro-3b3d15/plain.txt

  — eight empty directories naming the filesystem of the machine that ran the copy, the linked
  file's content at the end of that path rather than under the link's name, and the linked
  directory's own content nowhere, since the walk does not follow links. The walk now mirrors the
  path it travelled, so a link lands where it stands.

  It mattered beyond a copy: `copyFilteredFiles()` is the staging step of `tarDirectory()` and
  `zipDirectory()`, so every archive of a tree holding a link carried those directories and lost
  what the link pointed at. A site whose `uploads` is a link was backed up without its uploads.

  The exclude patterns and the filter callback now receive the path the walk travelled rather than
  its resolved form. For a link they see the link instead of its target, which is the point; for
  everything else the two differ only when the source directory is itself given through a link or
  as a relative path.

- `deleteDirectory()` no longer stops on a symbolic link. A link to a directory that still existed
  answered `true` to `SplFileInfo::isDir()`, so the walk called `rmdir()` on the link itself, which
  the system refuses: the deletion stopped in the middle of the tree and threw `Failed to remove
  directory "<target>"` — naming the directory behind the link rather than the link that blocked.
  `isLink()` is now tested before `isDir()`, and a link is removed with `unlink()` whether it points
  to a directory or to a file and whether its target still exists or not. Messages name
  `getPathname()`, so the path reported is the one that blocks. If `$path` is itself a link to a
  directory, the link alone is removed and its target is kept, so the call does not recurse at all.
  Nothing is ever deleted through a link, which was already true and stays true.

  Whether the defect showed depended on the order the filesystem handed the entries back: with the
  link's target inside the tree and removed first, the link was left dangling, `isDir()` answered
  `false`, and `unlink()` took it. That is why it passed on macOS and broke a caller's CI on Linux,
  on 2026-10-30. Six tests cover it, one case each: a link to a directory outside the tree, a link
  to a file outside it, a dangling link, a link pointing inside the tree, `$path` itself a link, and
  the message naming the link instead of its target.

## [1.5.1] - 2026-10-29

### Fixed

- `getMimeType()` no longer calls `finfo_close()`. Since PHP 8.1 `finfo_open()` returns a `finfo`
  object that PHP frees on its own, so the call did nothing; PHP 8.5 deprecates it and printed
  `Deprecated: finfo_close() is deprecated since 8.5` on every MIME detection — every `untar()`,
  `unzip()` and archive check. A new test, `SourceHasNoFinfoCloseTest`, reads all of `src/` with
  its comments stripped and fails if `finfo_close(` comes back.

## [1.5.0] - 2026-10-24

Encryption no longer reads the file it encrypts. `encrypt()` and `decrypt()` each loaded the whole
payload into memory, and the measurement is the reason this release exists: on 2026-10-24, in a VM
with 3.8 GB of RAM, **a 300 MB file peaked at 1.18 GB — four times its size** (the ciphertext, a
copy of it, the plaintext, and the write), and **a 1 GB file had the process killed by the kernel's
OOM killer**: `Out of memory: Killed process (php)` in `dmesg`, and nothing anywhere else. No
exception, no stack trace, no log line — an operation that neither succeeded nor failed. For a
caller archiving WordPress sites, a 2.45 GB archive asked for about 10 GB of RAM, which made
backup, restore and archive impossible on exactly the sites that most needed them. `maxInputBytes`
existed but defaulted to `null`, so nothing stood in the way.

The new **V3** format cuts the plaintext into blocks and seals each one on its own. Measured after
the change: a **100 MiB round trip under `memory_limit=48M` peaks at 30 MiB** and takes 1.3 s.

Fixing one half of a backup's life exposed the other. `untar()` decompressed through PharData,
which **rebuilds the archive in memory before reading it** — so the archive this library had just
written could not always be read back, and an extraction cost twice the archive in RAM plus an
uncompressed copy on disk. Extraction now goes through the system `tar` wherever there is a GNU
one, and the whole pipeline — archive, encrypt, decrypt, extract — runs at constant memory.

### Added

- **Format V3**, written by `encrypt()` from now on: a 31-byte header
  (`OPHE` + version + KDF + block-size exponent + 16-byte salt + 8-byte nonce prefix) followed by
  frames of `[encrypted block][16-byte GCM tag]`. The nonce of block *i* is the per-file prefix
  followed by `pack('N', i)`, so no two blocks of a file share one.
- **The associated data that makes the format whole** — `encryptionBlockAad( $header, $index,
  $isFinal )`. A GCM tag alone proves a block was sealed with the key and nothing more; sealed with
  no associated data, every frame authenticates on its own, and four rewrites performed **without
  the key** go undetected: cutting the file short, swapping two frames, dropping one from the
  middle, and splicing two files encrypted with the same passphrase. Binding the header, the block
  index and a final-block flag refuses all four. The flag is decided **at read time** from the
  cursor against the file size, which is what makes a truncation present a frame sealed as
  non-final where a final one belongs.
- **`encryptionBlockNonce( $noncePrefix, $index )`** — the counter is bounded, because
  `pack('N', 2**32)` wraps silently to zero, and a repeated nonce under one AES-GCM key does not
  degrade security, it collapses it.
- **`assertBlockSizeExponent( $exponent )`** — the exponent is one byte of a header the reader
  meets before anything has been authenticated, so a crafted file can ask for 1-byte blocks
  (millions of tag verifications) or a 2^255-byte allocation. Bounded to 2^16–2^30 on write and on
  read.
- **`availableMemoryBytes()`** and **`parseMemoryLimit()`** — the memory budget of the current
  process: `memory_limit` first, `/proc/meminfo`'s `MemAvailable` only when it is `-1`. `null`
  means *unknown*, never *unlimited*.
- **`kdfIsAvailable()`** — whether the KDF a file names can be run on this host. `ext-sodium` is a
  suggestion of this package, not a requirement, so the two ends of an archive's life do not have
  to agree on it.
- **`OpenSSLFileEncryption::$blockSizeExponent`** (fourth constructor argument) — the block size
  this instance writes, 8 MiB by default, validated in the constructor.
- **`xz` and `zstd` archives**, written and read back. `tar` had carried `--xz` for two releases
  without `tar()` ever being able to reach it, and gained `--zstd` in one line; the work was the
  other direction. `hasTarExtension()`, `hasTarMimeType()`, `tarIsCompressed()`,
  `tarCompressionOfFile()`, `tarFileInfo()` and `untar()` each had to learn the two formats,
  because a format written and not read back is the defect the rest of this release was spent
  fixing. **Both need the system `tar` and the matching program** — `Phar` compresses through PHP
  extensions and PHP has none for either — so an `xz` or `zstd` archive is readable where there is
  a GNU tar, and `untar()` says exactly that where there is not. `lzma` and `lz4` are deliberately
  absent: `xz` superseded the first, and GNU tar has no flag for the second.
- **`tarWritableCompressions()`** — what this host can actually write, which is not a property of
  this library but of the machine: PharData offers `gzip` and `bzip2` through PHP extensions, the
  system `tar` offers whatever program it finds. A host can write `.tar.zst` where the one beside
  it cannot, with the same code. It is also what a `doctor` command should print.
- **`tarProcessEnvironment()`** — the environment every `tar` child is given.
- **`tools/check-wiki-links.php`** (`composer wiki:links`) — a development tool, not library code: it
  checks every internal link of the wiki, the files and the anchors, with GitHub's own anchor
  algorithm. Run for the first time it found eleven links that could not resolve, none of them
  recent, because a broken anchor looks exactly like a working one.
- **Extraction through the system `tar`**, chosen by `untar()` before anything is written:
  `untarBinaryHandles()` answers whether there is a GNU tar **and** the program it pipes through
  (`ext-zlib` does not help: it is PharData that decompresses in PHP, not `tar`);
  `tarCompressionOfFile()` reads how an archive is compressed from its own first bytes rather than
  from its name; `untarEntries()` lists what an archive holds, in one streaming pass, for the three
  guarantees that need the contents in advance; `untarWithBinary()` extracts, always with
  `--no-same-owner` so an archive cannot decide who owns the files it is unpacked into, and with
  `-p` only when `keepPermissions` asks; `untarAssertExtractable()` holds the guards themselves, so
  the dry run, the refusal to overwrite and the decompression-bomb cap are enforced once for both
  engines instead of twice; and `untarUniqueAlias()` lets the PharData path decompress the same
  archive twice in one process.

### Changed

- **`encrypt()` streams and produces V3.** An empty input still writes one frame — an empty block
  and its tag. Were an empty file just a header, stripping every frame from a one-block file would
  produce something that decrypts to nothing, in silence, which is the one truncation a per-block
  tag cannot catch.
- **`decrypt()` dispatches on the version** it finds, and checks the output path **before** reading
  anything: a streaming read has already written part of its output by the time the old checks ran.
- **Both directions write to `<destination>.part` and `rename()` it into place.** The V2
  `decrypt()` held the whole plaintext before writing a byte, so it could not leave a partial file;
  a streaming one can, and half a plaintext looks exactly like a whole one.
- **`isEncryptedFile()` reads the first bytes, not the file.** Deciding what a file is takes 31
  bytes; the previous version spent the file's size in memory to answer a yes-or-no question.
- **A file bearing the `OPHE` magic with an unknown version is refused by name**, instead of being
  run through the V1 path — which has no integrity check and would emit whatever AES-CBC made of it.

### Fixed

- **An archive this library wrote can be read back by this library.** Since 1.3.0 `tar()` writes
  through GNU tar, which stores long names without difficulty, while `untar()` decompressed through
  PharData — and `PharData::decompress()` has PharData **write** a new `.tar` before reading it, so
  its writer's refusal of any path component over 100 bytes (the `ustar` limit) applied to reading
  as well. Measured on 2026-10-24: a `.tar.gz` holding one 154-byte name failed to extract with
  *"filename ... is too long for tar file format"*, while the same archive uncompressed extracted
  fine — and a stock WordPress carries such a path, in `elementor-pro`. For a caller backing up
  WordPress sites, the backup was written and could not be restored, and the message read as a
  damaged archive. `tar` has no such limit. Where PharData is still the only engine, the refusal
  now names the limit, says it is not damage, and names the remedy.
- **The test suite passes on a host without `ext-bz2`.** The extension is a suggestion of this
  package, and on a Debian with `php-cli` and no `php-bz2`, six `Bzip2FileTest` tests failed —
  carried since it stopped being a requirement. Skipping them would have fixed nothing:
  `failOnSkipped` is on, so a skip fails the suite just the same. What is true on such a host is
  that `bzip2File()` and `bunzip2File()` refuse by naming the extension rather than dying on an
  undefined `bzopen()`, so that is what those tests now assert there, and the normal behaviour
  here — green in both environments without a single skip. The guards themselves were never
  exercised, being `@codeCoverageIgnore`d as *"ext-bz2 is present in the test environment"*; a new
  test stages a host without them in a child started with `disable_functions=bzopen,…`.
- **`tar` can find its compressor.** `proc_open()` given an environment **replaces** the whole of
  it, and `tar` compresses nothing itself: `--xz` makes it spawn `xz` through a shell. With no
  `PATH`, that shell fell back to a built-in default — `/usr/bin:/bin` on a Mac — so `gzip` and
  `bzip2` were found and anything installed elsewhere was not, on a host where
  `tarCompressorExists()` had just found it on this process's own `PATH` and answered yes. The
  check looked at one environment and the work ran in another. It went unnoticed because `tar()`
  refused `xz` before ever reaching the binary; `--zstd` would have met it on the first call.
- **A compression `tar()` cannot write is refused by name, and about the right thing.** The
  refusal used to come out of `TarExtension::getCompressionExtension()` while it assembled a
  temporary path for the PharData branch — seventeen lines before the engines had been looked at —
  so *"Compression type 'xz' is not supported"* was said of a library whose system `tar` could
  write it perfectly well. That path is now computed inside the branch that uses it, and the
  refusal names what is missing (`xz needs the system GNU tar and its xz program`) or that the
  format is not written at all, and in both cases what this host does write.
- **The same compressed archive can be extracted twice in one process.** It failed on the PharData
  path with *"a phar with that name already exists"*: `PharData::decompress()` writes a `.tar`
  named after the archive and registers it in a list that removing the file does not clear. A
  caller restoring several sites in one run met it on the second — the shape of the only caller
  this library has. `Phar::unlinkArchive()` is the documented way to clear both and **corrupted the
  Zend heap** when called from `untar()`, so the collision is avoided rather than cleaned up:
  `untarUniqueAlias()` gives the archive a uniquely named hard link, no bytes copied whatever it
  weighs, and the `.tar` inherits that name. Both are removed at the end.
- **Extraction no longer costs the archive in memory, or a copy of it on disk.** The same rebuild
  peaked at ×2.26 of a 60 MB archive and ×2.04 of a 200 MB one — about 5 GB for a 2.45 GB backup —
  and wrote the uncompressed `.tar` beside it for the length of the extraction. Measured after the
  change: extracting a 1 MiB archive and a 100 MiB one under `memory_limit=48M` cost the same, and
  the difference that remains belongs to `assertTar()` asking `finfo` for the MIME type, not to the
  extraction. Speed was never the problem: PharData extracted the same archive in 0.98 s against
  0.82 s for `tar`.
- **An archive whose key was derived with Argon2id is now refused by name where `ext-sodium` is
  absent.** Measured on 2026-10-24 with `disable_functions=sodium_crypto_pwhash`: a file written
  on a host that has the extension, read on one that does not, reported *"Decryption failed due to
  incorrect passphrase or corrupted data"* — on an intact archive, with the right passphrase,
  because the real cause (`deriveKey: Argon2id requested but the sodium extension is not loaded`)
  sat in a wrapped exception that no command line prints. For someone restoring a backup, the most
  misleading report available: it sends them after a lost secret or a corrupt file instead of an
  extension that installs in a minute. The reader now names the extension and states that the
  passphrase is not in question. Naming it gives nothing away — a missing extension is a property
  of the reader's own machine — whereas *why* a tag failed stays generic, and an unknown KDF byte
  keeps the generic message too, since that is a forged or corrupt header rather than a missing
  implementation. Files written without sodium use PBKDF2-SHA256, which is native and reads
  anywhere; this was never a one-way format, only a one-way message.
- **A V1 or V2 file past the memory budget is now refused with a sentence** naming the format, the
  size, what reading it would cost, the budget it was measured against, and what the operator can
  do. PHP exposes no incremental AEAD API, so a single-tag blob genuinely cannot be verified in
  pieces — what it can do is say so instead of disappearing. The guard is inert when the budget is
  unknown, and does not apply to V3.

### Compatibility

- **V1 and V2 files remain readable.** `encrypt()` then `decrypt()` migrates one.
- **An `xz` or `zstd` archive needs a GNU tar to be read.** PharData decompresses through PHP
  extensions, which cover `gzip` and `bzip2` only. A `.tar.zst` written on a server is unreadable
  on a host with no system `tar` — the same shape of trap as an Argon2id archive on a host without
  `ext-sodium`, and said as plainly.
- **A file's KDF must be runnable where it is read.** The header names the KDF, which is what lets
  a reader pick the right one; it cannot make it available. An archive written with Argon2id needs
  `ext-sodium` on the host that restores it.
- **A V3 file is not readable by an earlier release of this library.** Writers and readers must be
  upgraded together; archives already written in V2 are unaffected.

## [1.4.0] - 2026-10-18

A format is recognized under every name it carries. `finfo` reports `audio/x-wav` for a WAV file where
the catalogue knows `audio/wav`, `text/xml` for an XML document where it knows `application/xml`:
read as different strings, the same file got **no extension** from `FileMimeType::getExtension()`, and
`validateMimeType()` **refused** it against a list naming the format the other way — a list allowing
`audio/wav` refused every WAV file. Measured on real files (PHP 8.4, fileinfo 8.4): WAV, raw AAC and XML
were the three formats affected; ogg, opus, mp3, flac, m4a, webm, mp4, mov, png, jpeg, gif, webp, bmp,
ico, tiff, heic, avif, svg, pdf, zip, gz, json, csv, txt, html and php already matched.

### Added

- **`normalizeMimeType( string $mimeType ) : string`** — brings a type name back to the reference name
  of its format: lower-cased, parameters dropped (`audio/wav; codecs=1`), then an alias replaced by the
  name the catalogue uses (`audio/x-wav` → `audio/wav`). A name without alias comes back cleaned.
- **`enums\MimeTypeAlias`** — the table it reads, each alias naming the same format as its reference:
  `audio/x-wav`, `audio/x-hx-aac-adts`, `text/xml` (reported by `finfo`); `audio/webm` → `video/webm`
  (declared by browsers for a voice recording, the container `finfo` reports as `video/webm`); and older
  names (`audio/wave`, `audio/vnd.wave`, `audio/x-aac`, `audio/x-flac`, `image/x-ms-bmp`,
  `application/x-gzip`). It is a class of its own: a constant of `FileMimeType` would be read as a type
  by `ConstantsTrait`. `MimeTypeAlias::UNKNOWN_BINARY` names `application/octet-stream`.

### Fixed

- **`FileMimeType::getExtension()` reads the aliases**, the case and the parameters of a type:
  `audio/x-wav` gives `.wav`, `Text/XML; charset=utf-8` gives `.xml`.
- **`validateMimeType()` accepts a format under any of its names.** Both the detected type and the
  allowed ones are normalized before the comparison: `['audio/wav']` accepts a WAV reported as
  `audio/x-wav`, and `['audio/x-wav']` one reported as `audio/wav`. Only names of the same format meet —
  another format is still refused. Allowing `audio/webm` allows a WebM video too, the container being the
  same. The error message still quotes the type as `finfo` reported it.

### Changed

- **`FileMimeType::getExtension( 'application/octet-stream' )` returns `null`**, no longer
  `['.app', '.db', '.enc', '.tar.gz.enc']`. It is the type `finfo` reports for a content it does not
  recognize: no extension can be told from it, and a caller taking the first one named any unknown file
  `….app`. The four formats keep their type the other way: `getFromExtension( '.db' )` still returns
  `application/octet-stream`.
- **The test suite is back to 100% line coverage.** The tar engine of 1.3.0 had left 21 lines no test
  reached, all in `archive/tar/`: on a machine with a GNU tar the binary compresses, so PharData never
  compressed under test; and nothing made the system tar fail, fail to start, or step aside. Tests now
  force PharData to write `.tar.gz` and `.tar.bz2`, run a fake tar that exits with an error (the
  half-written archive is removed, the error carries what tar said), point the engine at a tar that
  cannot start, and empty the `PATH` of the compressor. Tests only: no behavior changes, and no line is
  marked `@codeCoverageIgnore` to get there.

## [1.3.0] - 2026-08-19

`tar()` hands the work to the system `tar` when there is one worth trusting, and keeps
`PharData` for everywhere else. Same archives, same names, same API.

**Why.** `PharData` writes tar archives in pure PHP. On the same 96 MB / 7 554-file tree,
producing the same archive, it took **311.8 seconds where GNU tar took 2.1** — and the gap
widens with size, since it writes the tar and then reads all of it back to compress it. It also
refuses any path component past the 100-byte `ustar` limit: one file of a stock WordPress
plugin set is over it, so a backup of an ordinary site could not be produced at all.

**Which binary.** GNU tar only. It stores names as raw bytes, exactly as `PharData` does —
verified on a tree of accented, CJK, quoted and spaced names, an empty directory, a symlink and
a deep path: the entry lists are identical. `bsdtar`, which macOS ships as `/usr/bin/tar`,
normalises filenames to Unicode NFD (`été.txt` becomes `e´te´.txt`), so an archive written on a
Mac would carry different names than the originals. Slower and identical beats faster and
subtly different, so macOS keeps `PharData` — unless a GNU tar is installed beside it
(`brew install gnu-tar`), which the search finds as `gtar` under either Homebrew prefix.

**When it declines.** The engine is chosen before anything is written and never revisited: no
GNU tar, several paths with no common parent, or a compression whose external compressor is
absent — `tar` pipes through `gzip`/`bzip2`/`xz` where `PharData` uses the PHP extensions, so a
host with `ext-bz2` and no `bzip2` program keeps the engine that works for it. A binary that is
present and *fails* raises instead of falling back: it is reporting something `PharData` would
meet as well, and retrying would spend minutes reaching the same wall with the reason discarded.

### Added

- `tarBinary()` — the system `tar` this library will use, or `null`. Public so that an
  application can report which engine is in place: a host that silently falls back to
  `PharData` is a host whose backups may stop fitting in their window, and a README is read
  once while a health check is read every day. `OIHANA_TAR_BINARY` overrides the search — a
  path to force one, an empty value to force `PharData`.
- `tarEntries()` / `tarEntriesByBase()` — what an archive is to contain and under which names,
  computed once for whichever engine writes it. The naming is the compatibility contract with
  every archive already written; two copies of those rules would drift, and the drift would
  only show the day someone tried to restore an old backup.
- `tarWithBinary()`, `tarCompressionFlag()`, `tarCompressorExists()`, `tarBinaryIsUsable()`.

### Changed

- `tar()` builds through the system binary where it can. Entry names are computed in PHP and
  handed over with `--no-recursion` on standard input, NUL-separated, so `tar` walks nothing
  and decides nothing — and so that sixteen thousand paths do not run into `ARG_MAX`.

### Fixed

- `tarEntries()` derives a member's name from the item rather than calling `getSubPathName()`
  on `RecursiveIteratorIterator`, which does not declare it: it worked through the forwarding
  of unknown calls to the inner iterator — valid at runtime, invisible to static analysis, and
  one refactor away from quietly returning something else.

## [1.2.0] - 2026-06-14

Backward-compatible release with two themes:

- a new `oihana\files\archive\zip` toolkit mirroring the existing `archive\tar` helpers;
- a "file toolkit complements" batch of standalone helpers — single-file copy/move
  (`copyFile`/`moveFile`/`renameFile`), whole-file read (`getFileContent`), atomic write
  (`writeFileAtomic`), `touchFile`, integrity (`fileChecksum`/`filesAreEqual`), single-file
  gzip/bzip2 (de)compression, file-size helpers (`getFileSize`/`formatFileSize`), disk-space
  helpers (`getFreeDiskSpace`/`getTotalDiskSpace`/`getDiskUsage`) and symbolic-link helpers
  (`createSymlink`/`isSymlink`/`readSymlink`), plus a shared `getMimeType` primitive.

It also deprecates `FindFileOption` in favour of `FindFilesOption`. No breaking changes:
existing files written by earlier versions and all public APIs remain compatible.

### Added

- **MIME primitive** — `oihana\files\getMimeType( string $file ): ?string`,
  the low-level `finfo` detector (returns `null` on failure, never throws)
  shared by the MIME helpers.
- **Single-file compression** — `oihana\files\gzipFile`/`gunzipFile` (via `ext-zlib`) and
  `oihana\files\bzip2File`/`bunzip2File` (via `ext-bz2`): chunked, streaming, no subprocess.
  `ext-zlib`/`ext-bz2` added to `suggest`.
- **Disk space** — `oihana\files\getFreeDiskSpace`, `oihana\files\getTotalDiskSpace` and
  `oihana\files\getDiskUsage` (typed wrappers around `disk_free_space`/`disk_total_space`),
  handy as a pre-flight guard before extracting archives.
- **Symbolic links** — `oihana\files\createSymlink` (with overwrite, allows dangling targets),
  `oihana\files\isSymlink`, and `oihana\files\readSymlink`.
- **Touch** — `oihana\files\touchFile( string $file , ?int $mtime = null , ?int $atime = null , bool $createDirectory = true )`,
  a typed `touch` wrapper that creates the file (and parent) on demand.
- **Atomic write** — `oihana\files\writeFileAtomic( string $file , string $content , int $permissions = 0644 )`,
  a temp-then-`rename` writer so concurrent readers never observe a partial file.
- **File size** — `oihana\files\getFileSize( string $file )` (typed wrapper around
  `filesize`) and `oihana\files\formatFileSize( int $bytes , int $precision = 2 )`
  (human-readable, base-1024 `B`…`PB`, units from the new `oihana\files\enums\FileSizeUnit`).
  Complements `tarFileInfo`/`zipFileInfo` `totalSize`.
- **Whole-file read** — `oihana\files\getFileContent( ?string $file , ?int $maxBytes = null )`,
  the read counterpart of `makeFile` (returns the full content as a string, with an
  optional defensive size cap).
- **File integrity** — `oihana\files\fileChecksum( string $file , string $algorithm = 'sha256' )`
  (streamed `hash_file`, validated algorithm) and
  `oihana\files\filesAreEqual( string $a , string $b , string $algorithm = 'sha256' )`
  (same-file / size short-circuits, then checksum comparison).
- **Single-file copy/move** — `oihana\files\copyFile`, `oihana\files\moveFile`
  and `oihana\files\renameFile` (overwrite control, directory destination,
  on-demand parent creation, typed `FileException`/`DirectoryException`,
  cross-filesystem move fallback). Complements the directory-level
  `copyFilteredFiles`.
- **MIME helper** — `oihana\files\hasMimeType( string $filePath , string|array $mimeTypes )`,
  a boolean substring-match MIME-type check (accepts a single type or a list) factored
  out of the tar/zip detection helpers.
- **Zip detection & validation** — `oihana\files\archive\zip\hasZipExtension`,
  `oihana\files\archive\zip\hasZipMimeType`, `oihana\files\archive\zip\validateZipStructure`,
  `oihana\files\archive\zip\assertZip`, `oihana\files\archive\zip\zipFileInfo`.
- **Zip creation** — `oihana\files\archive\zip\zip` (files/dirs, preserved root,
  empty directories, DEFLATE/STORE per-entry compression) and
  `oihana\files\archive\zip\zipDirectory` (exclude / filter / metadata),
  mirroring the `archive\tar` creation helpers.
- **Zip extraction** — `oihana\files\archive\zip\unzip` (dry-run, overwrite control,
  optional Unix-permission restore via `keepPermissions`, Zip Slip and
  decompression-bomb guards via `maxEntries` / `maxSize`),
  mirroring `oihana\files\archive\tar\untar`.
- **Directory staging helper** — `oihana\files\copyFilteredFilesWithMetadata`,
  the filtered-copy + optional `.metadata.json` + non-empty guard shared by
  `tarDirectory` and `zipDirectory`.
- **Enums** — `oihana\files\enums\ZipOption`, `oihana\files\enums\ZipInfo`.

### Changed

- `oihana\files\archive\tar\hasTarMimeType` and `oihana\files\archive\zip\hasZipMimeType`
  now delegate to `oihana\files\hasMimeType` (no behavior change).
- `oihana\files\hasMimeType`, `images\getImageMimeType`, `archive\tar\tarFileInfo`
  and `archive\zip\zipFileInfo` now delegate MIME detection to
  `oihana\files\getMimeType` (no behavior change).
- `oihana\files\archive\tar\tarDirectory` now delegates its staging step to
  `oihana\files\copyFilteredFilesWithMetadata` (no behavior change).
- `composer.json` now requires `ext-zip`.

### Deprecated

- `oihana\files\enums\FindFileOption` is deprecated in favour of
  `oihana\files\enums\FindFilesOption` (the one used by `findFiles`). It is now a
  value-identical alias whose constants mirror `FindFilesOption`, and will be
  removed in a future major release.

### Fixed

- Failure paths no longer emit a stray native `E_WARNING` before throwing their
  typed exception. `makeDirectory`, `makeTimestampedDirectory`, `makeFile`,
  `getFileLinesGenerator` and `archive\zip\zip` now `@`-suppress their fallible
  native call (`mkdir`/`chmod`/`fopen`/`ZipArchive::open`) — the error is already
  reported by the `DirectoryException`/`FileException` that follows. This keeps the
  warning from breaking strict downstream test suites (`failOnWarning=true`) that
  exercise these error paths, and aligns these calls with the `@`-suppression
  already used elsewhere in the library (e.g. `makeTemporaryDirectory`, `writeFileAtomic`).

## [1.1.0] - 2026-06-09

Backward-compatible release: new helpers, security hardening, and a test suite
brought to 100% line coverage. Files written by 1.0.0 remain readable.

### Added

- **File reading** — `oihana\files\clearFile`, `oihana\files\countFileLines`, `oihana\files\getFileLines`, `oihana\files\getFileLinesGenerator`.
- **MIME / images** — `oihana\files\images\getImageMimeType`, plus the enums `oihana\files\enums\ImageFormat`, `oihana\files\enums\AudioMimeType`, `oihana\files\enums\ImageMimeType`, `oihana\files\enums\VideoMimeType`.
- **OpenSSL V2 building blocks** — `oihana\files\openssl\deriveKey`, `oihana\files\openssl\bestAvailableKdf`, `oihana\files\openssl\isAeadCipher`, and the format-constants class `oihana\files\openssl\enums\EncryptionFormat`.
- **Discovery options** — `oihana\files\enums\FindFilesOption`, `oihana\files\enums\RecursiveFilePathsOption`.
- **Extensions / MIME types** — `.cbor` (`application/cbor`); `.cose` (`application/cose`, `application/cose.enc`).

### Changed

- `oihana\files\openssl\OpenSSLFileEncryption::encrypt()` now writes the **V2** on-disk format (AES-256-GCM) by default. The constructor's `$cipher` parameter now only governs **reading legacy V1** files (see *Security*).
- `oihana\files\openssl\OpenSSLFileEncryption::hasEncryptedFileSize()` now uses `filesize()` instead of loading the whole file into memory.
- `oihana\files\makeFile` / `oihana\files\makeDirectory` no longer emit a stray PHP warning before throwing when `chown()` / `chgrp()` fails.
- The test suite is raised to **100% line coverage** (1416/1416 lines, 38/38 methods). Adds a GitHub Actions CI workflow (PHP 8.4) and coverage tooling (`composer coverage` / `composer coverage:md`, `tools/clover-to-markdown.php`).

### Security

- Refactors `oihana\files\openssl\OpenSSLFileEncryption` to the **V2 on-disk format**: AES-256-GCM (AEAD) with a built-in integrity tag, a KDF (Argon2id via `ext-sodium`, PBKDF2-SHA256 600 000-iteration fallback), a per-file random salt + IV, `random_bytes` randomness and a magic header (`OPHE\x02`). **Backward-compatible**: legacy V1 files (CBC, no MAC) are still readable by `decrypt()` via auto-detection. Tampering on V2 ciphertext is now detected and reported as a `RuntimeException`.
- Hardens `oihana\files\requireAndMergeArrays` with a per-file validation pipeline (non-empty string, realpath-resolved file, case-insensitive `.php` extension) and an optional `$allowedBase` parameter to constrain paths under a trusted root. Mitigates arbitrary file inclusion (RCE) when paths come from untrusted sources. Backward-compatible for legitimate usages.
- Adds opt-in **decompression-bomb** protection to `oihana\files\archive\tar\untar` via the new `TarOption::MAX_EXTRACTED_SIZE` option: the archive is pre-scanned and a `RuntimeException` is thrown **before** any file is written if the sum of the entries' uncompressed sizes exceeds the cap. Default `null` preserves the historical unbounded behaviour.
- Adds opt-in **read size caps** to guard against OOM on untrusted inputs: a `?int $maxBytes` parameter on `oihana\files\getFileLines` and `oihana\files\requireAndMergeArrays` (per file), and a `?int $maxInputBytes` constructor parameter on `oihana\files\openssl\OpenSSLFileEncryption` (applied at the start of `encrypt()` / `decrypt()`). A `RuntimeException` is thrown **before** the file is read. Default `null` preserves the historical behaviour.
- Documents the **ReDoS** (Regular Expression Denial of Service) attack surface on `oihana\files\findFiles`, `oihana\files\shouldExcludeFile` and `oihana\files\copyFilteredFiles` — these are designed for trusted patterns (configuration, internal code). Adds `@security` DocBlock notes, a dedicated section in `wiki/{fr,en}/security.md`, and inline warnings in `wiki/{fr,en}/files/discovery.md`. No code change.
- Adds `wiki/{fr,en}/security.md` as the global security rubric (covered / not-covered threats, user best practices, vulnerability reporting policy).

### Fixed

- `oihana\options\Options::toArray()` LSP signature conflict (and documents the deferral of `Options::clone`).

### Documentation

- Adds the bilingual `wiki/{fr,en}/testing.md` guide: running the PHPUnit suite, measuring coverage, and the `@codeCoverageIgnore` policy.
- Fixes the `oihana\files\path\computeRelativePath` docblock example (`'../..'`, not `'../../'`).
- Aligns the wiki with the V2 OpenSSL behaviour and the TOML path-resolution logic.

## [1.0.0] - 2025-08-13

Initial public release. Entries are grouped by namespace; each function or class
is listed with a one-line summary.

### Added

#### `oihana\files` — file & directory operations

Core, framework-agnostic helpers to inspect, create, copy, delete and discover files and directories, with explicit validation.

- `assertDirectory` — throws a `DirectoryException` unless the path is an existing (optionally readable/writable) directory.
- `assertFile` — throws a `FileException` unless the path is an existing readable file (optional MIME / writable checks).
- `assertWritableDirectory` — asserts a directory exists and is writable.
- `copyFilteredFiles` — recursively copies a tree, with exclude patterns and an optional filter callback.
- `deleteDirectory` — recursively removes a directory and its contents.
- `deleteFile` — removes a single file (optional existence / permission assertions).
- `deleteTemporaryDirectory` — removes a directory resolved under the system temp directory.
- `findFiles` — lists entries with mode / pattern / recursion / sort options (returns `SplFileInfo[]`).
- `getBaseFileName` — returns a file name without its (possibly multi-part) extension.
- `getDirectory` — normalizes a path to a directory string (optionally asserting it).
- `getFileExtension` — returns a file's extension (multi-part aware, e.g. `.tar.gz`).
- `getHomeDirectory` — returns the current user's home directory as a canonical path.
- `getOwnershipInfos` — returns owner / group ownership information for a path.
- `getRoot` — returns the root segment of a path.
- `getSchemeAndHierarchy` — splits a path into its scheme and its hierarchical part.
- `getTemporaryDirectory` — resolves a path under the system temp directory (without creating it).
- `getTimestampedDirectory` — builds a timestamped directory path.
- `getTimestampedFile` — builds a timestamped file path.
- `hasDirectories` — tells whether a directory contains sub-directories.
- `hasFiles` — tells whether a directory contains files.
- `isLinux` / `isMac` / `isWindows` / `isOtherOS` — OS-family predicates (memoized).
- `makeDirectory` — creates a directory (recursive, permissions, owner / group).
- `makeFile` — writes a file (content, permissions, owner / group, append / overwrite options).
- `makeTemporaryDirectory` — creates a directory under the system temp directory.
- `makeTimestampedDirectory` — creates a timestamped directory.
- `makeTimestampedFile` — creates a timestamped file.
- `recursiveFilePaths` — returns file paths under a tree (extension filters, excludes, max depth).
- `requireAndMergeArrays` — `require`s several PHP array files and deep-merges them.
- `shouldExcludeFile` — tells whether a path matches any exclusion pattern.
- `sortFiles` — sorts an `SplFileInfo[]` by name / size / type / time criteria.
- `validateMimeType` — validates a file's MIME type against an allow-list.

#### `oihana\files\path` — path manipulation

Pure, filesystem-agnostic path helpers (Unix, Windows, URL and `phar://` aware).

- `canonicalizePath` — resolves `.` / `..` segments, normalizes separators and expands `~`.
- `computeRelativePath` — computes the relative path between two already-normalized relative paths.
- `directoryPath` — returns the directory portion of a path.
- `extractCanonicalParts` — splits a path into its canonical segments (helper of `canonicalizePath`).
- `isAbsolutePath` — tells whether a path is absolute.
- `isBasePath` — tells whether a path lies inside a base directory.
- `isLocalPath` — tells whether a path is local (no remote scheme).
- `isRelativePath` — tells whether a path is relative.
- `makeAbsolute` — turns a relative path into an absolute one against a base path.
- `makeRelative` — turns an absolute path into one relative to a base path.
- `joinPaths` — joins segments into a single normalized path.
- `normalizePath` — unifies separators and collapses redundant ones.
- `relativePath` — convenience wrapper returning the relative path between two paths.
- `splitPath` — splits a path into its root and the remainder.

#### `oihana\files\archive\tar` — tar archives

Create, inspect and extract `.tar` / `.tar.gz` / `.tar.bz2` archives via the `phar` extension.

- `assertTar` — throws unless the file is a valid tar archive.
- `hasTarExtension` — tells whether a filename carries a tar-family extension.
- `hasTarMimeType` — tells whether a file's MIME type is a tar type.
- `tar` — creates an (optionally compressed) tar archive from a set of paths.
- `tarDirectory` — convenience wrapper to archive a whole directory.
- `tarFileInfo` — returns metadata about a tar file (validity, compression, file count, total size).
- `tarIsCompressed` — tells whether a tar file is compressed.
- `untar` — extracts a tar archive (overwrite / dry-run options).
- `validateTarStructure` — lightweight structural validity check of a tar file.

#### `oihana\files\phar` — Phar helpers

- `assertPhar` — throws unless the `phar` extension and `PharData` are available.
- `getPharBasePath` — returns the on-disk base path of a `PharData` instance.
- `getPharCompressionType` — maps a `CompressionType` to the matching `Phar::*` constant.
- `preservePharFilePermissions` — re-applies archived file permissions after extraction.

#### `oihana\files\openssl` — file encryption

- `OpenSSLFileEncryption` — encrypts / decrypts files with OpenSSL, IV embedded in the output.

#### `oihana\files\toml` — TOML configuration

- `resolveTomlConfig` — loads a TOML config file, deep-merges it with defaults, and runs an optional init callback.

#### `oihana\files\options` — typed options objects

- `MakeFileOptions` — typed options object consumed by `makeFile()`.
- `OwnershipInfos` — typed object describing file ownership (owner / group).

#### `oihana\files\enums` — strongly-typed enumerations

Constant classes that replace magic strings across the library.

- `CanonicalizeBuffer` — internal static cache backing `canonicalizePath()`.
- `CompressionType` — supported compression algorithms (`none`, `gzip`, `bzip2`, …).
- `FileExtension` — catalogue of file extensions and their MIME mapping.
- `FileMimeType` — catalogue of MIME types and their extension mapping.
- `FindFileOption` — option keys for `findFiles()`.
- `FindMode` — discovery mode (`files`, `dirs`, `both`).
- `MakeDirectoryOption` — option keys for `makeDirectory()`.
- `MakeFileOption` — option keys for `makeFile()`.
- `OwnershipInfo` — keys describing ownership information.
- `TarExtension` — tar-family extensions and their compression mapping.
- `TarInfo` — keys of the `tarFileInfo()` result.
- `TarOption` — option keys for `untar()`.

#### `oihana\files\exceptions` — typed exceptions

- `DirectoryException` — directory-related failures.
- `FileException` — file-related failures.
- `UnsupportedCompressionException` — an unsupported compression type was requested.

#### `oihana\options` — generic options base

Cross-cutting base used by the typed options objects above.

- `Option` — maps public property names to command-line option names.
- `Options` — abstract base for hydratable / serializable options objects.
