# Images — `oihana\files\images`

Four functions to make the **copy of an image** that is served: turn it upright, fit it into a box, remove its hidden
data, write it to the disk. They work on an `Imagick` object already open: reading the original and choosing the size
are left to the caller; `fitDimensions` tells the size of a copy without the image, and `imageHasAlpha` helps to
choose its format. A fourth, `getImageDimensions`, measures a file before any decoding; `readImageData` reads what the photo tells of itself — position, date, camera, author, caption ([below](#the-data-of-the-photo)). The fifth function of the folder, `getImageMimeType`, is described in [mime.md](../files/mime.md#getimagemimetype).

> 💡 They need the **`imagick`** extension, declared under `suggest` in `composer.json`: an application that does
> not touch images does not have to install it. [`readSvg`](#readsvg), [`getSvgDimensions`](#getsvgdimensions) and
> [`getSvgThreats`](#getsvgthreats) are the exception: a SVG is a text, which they read with the `dom` and `libxml`
> extensions.

| Function | Role |
|---|---|
| [`getImageDimensions`](#getimagedimensions) | reads the width and the height upright, without decoding the image |
| [`orientImage`](#orientimage) | turns the image upright, as the orientation written by the camera asks |
| [`fitImage`](#fitimage) | fits the image into a box: whole (`contain`) or filling it (`cover`), never made larger |
| [`fitDimensions`](#fitdimensions) | the size of a fitted image, computed without the image |
| [`imageHasAlpha`](#imagehasalpha) | tells whether the image has transparency |
| [`getSvgDimensions`](#getsvgdimensions) | reads the width and the height of a SVG, that is its shape |
| [`getSvgThreats`](#getsvgthreats) | tells what makes a SVG unsafe: the code it carries, what it loads from elsewhere |
| [`readSvg`](#readsvg) | reads a SVG as a browser reads it |
| [`stripImageMetadata`](#stripimagemetadata) | removes the hidden data (position, camera, date), keeps the color profile |
| [`writeImage`](#writeimage) | writes the image in a format and a quality, never leaving a half-written file |
| [`readImageData`](#readimagedata) | reads the position, the date of the shot, the camera, the author, the caption and the keywords |
| [`readExifProfile`](#readexifprofile) | reads the entries of an EXIF block, byte by byte |
| [`exifDegrees`](#exifdegrees), [`exifDateTime`](#exifdatetime) | an EXIF coordinate and date, in decimal degrees and in ISO 8601 |
| [`buildExifProfile`](#buildexifprofile), [`buildIptcBlock`](#buildiptcblock) | write an EXIF block (`ExifEntry` entries) and an IPTC block |

## The path of a copy

```php
use oihana\files\enums\ImageFormat ;
use oihana\files\enums\WriteImageOption ;

use function oihana\files\images\fitImage ;
use function oihana\files\images\orientImage ;
use function oihana\files\images\writeImage ;

$image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ; // upright
fitImage( $image , 640 ) ;                                        // 640 px wide at most

writeImage( $image , '/var/cache/photos/photo-640.webp' ) ;        // WebP, no position, no camera
```

The original is not touched: it keeps all the camera wrote in it. Only the copy is cleaned.

---

## The data of the photo

What a photo tells of itself, beside its pixels: where and when it was taken, with what camera, by whom, what it
shows. An image only **pinged** (`Imagick::pingImage()`) carries them: nothing is decoded.

```php
use function oihana\files\images\readImageData ;

$image = new Imagick() ;
$image->pingImage( '/var/uploads/photo.jpg' ) ;

$data = readImageData( $image ) ;

$data->hasLocation() ; // true
$data->latitude ;      // 43.6047
$data->longitude ;     // -1.4442
$data->dateCreated ;   // '2026-05-14T10:32:07+02:00'
$data->make ;          // 'Fictive'
$data->keywords ;      // [ 'facade' , 'larch' ]
```

### `readImageData`

```php
readImageData( Imagick $image ) : ImageData
```

Reads the **EXIF** block (through [`readExifProfile`](#readexifprofile)) and the **IPTC** block (through
`iptcparse()`, of PHP):

| Data | From |
|---|---|
| the position — latitude, longitude, altitude | EXIF, GPS directory; whole or not at all: a latitude beyond 90°, a longitude beyond 180°, or one without the other, give no position |
| the date of the shot | EXIF, in ISO 8601, with its offset when the camera wrote it ([`exifDateTime`](#exifdatetime)) |
| the camera — maker, model | EXIF |
| the author, the copyright, the caption | the IPTC first, then the EXIF: the EXIF writes them in ASCII, the IPTC keeps the accents |
| the keywords | IPTC only, each once |
| the orientation, 1 to 8 | EXIF |

A text is trimmed, an empty one is `null`; a text that is not UTF-8 is read as Latin-1, the encoding of older cameras
and software. The image is not changed.

### `ImageData`

The value returned, read only: `latitude`, `longitude`, `altitude`, `dateCreated`, `make`, `model`, `author`,
`copyright`, `caption`, `keywords` (a list), `orientation`. A missing or unreadable value is `null`.

| Method | Returns |
|---|---|
| `hasLocation()` | whether the photo gives its position |
| `isTurned()` | whether the photo lies on its side (orientation 5 to 8): its width and its height swap once upright |

### `readExifProfile`

```php
readExifProfile( string $profile ) : array
```

Reads an EXIF block byte by byte — the main directory, then the ones of the photo and of the position it points to —,
in both byte orders (`II`, `MM`), with or without its `Exif\0\0` header. Returns the entries by directory
(`ExifDirectory`), then by number (`ExifTag`):

```php
$exif = readExifProfile( $image->getImageProfile( 'exif' ) ) ;

$exif[ ExifDirectory::MAIN ][ ExifTag::MAKE ] ;        // 'Fictive'
$exif[ ExifDirectory::GPS  ][ ExifTag::GPS_LATITUDE ] ; // [ 43.0 , 36.0 , 16.92 ]
```

> 💡 Imagick also gives the EXIF values as properties (`getImageProperties( 'exif:*' )`), but loses some on the way:
> a byte comes out as a dot — an altitude above and one below the sea level read the same —, a character beyond
> ASCII too.

A text comes as a string without its ending NUL, a number as an int, a fraction as a float (`null` when its
denominator is zero), several numbers as a list. An entry pointing outside the block, or of an unknown type, is left
out: a damaged block gives what it can, never an error.

### `exifDegrees`

```php
exifDegrees( mixed $value , mixed $side ) : ?float
```

Degrees, minutes, seconds and their side (`CompassPoint`) → decimal degrees; the south and the west are negative.
`exifDegrees( [ 1.0 , 26.0 , 39.12 ] , 'W' )` returns `-1.4442`.

### `exifDateTime`

```php
exifDateTime( mixed $date , mixed $offset = null ) : ?string
```

`'2026:05:14 10:32:07'` and `'+02:00'` → `'2026-05-14T10:32:07+02:00'`. A date that is no date (`0000:00:00
00:00:00`, a 31st of February) returns `null`; an offset that is not `±HH:MM` is left out.

---

## Writing the data of a photo

PHP reads an EXIF block (`exif_read_data()`) but writes none; it puts an IPTC block in a JPEG (`iptcembed()`) but does
not make it. These two functions do the other half: write a caption, an author, a copyright in an image handed to a
third party, fix a date, make a test photo.

```php
use oihana\files\enums\ExifTag ;
use oihana\files\enums\IptcTag ;
use oihana\files\images\ExifEntry ;

use function oihana\files\images\buildExifProfile ;
use function oihana\files\images\buildIptcBlock ;

$image->profileImage( 'exif' , buildExifProfile
(
    main  : [ ExifEntry::text( ExifTag::ARTIST , 'Jane Doe' ) ] ,
    photo : [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ] ,
)) ;

$jpeg = iptcembed( buildIptcBlock( [ IptcTag::CAPTION => 'North front' , IptcTag::KEYWORDS => [ 'cladding' ] ] ) , '/var/uploads/photo.jpg' ) ;
```

### `ExifEntry`

One entry of an EXIF block: its number (`ExifTag`), its type (`ExifType`), its values. Three constructors:
`ExifEntry::text( $tag , $text )`, `ExifEntry::numbers( $tag , $type , [ … ] )` (bytes, shorts, longs, signed longs),
`ExifEntry::fractions( $tag , [ [ numerator , denominator ] , … ] , $signed )`.

An entry is **checked when made** — a number from 0 to 65535, a known type, a text without NUL, numbers within their
type, no zero denominator, at least one value — and refused with an `InvalidArgumentException`: a block is never
written false.

### `buildExifProfile`

```php
buildExifProfile( array $main , array $photo = [] , array $gps = [] , bool $littleEndian = false ) : string
```

Writes the block [`readExifProfile`](#readexifprofile) reads back: its `Exif\0\0` header, then the TIFF bytes, in
`MM` or `II`. The places of the directories of the photo and of the position are written by the function; an empty
directory is not written; the entries are written in the order of their numbers, as the TIFF asks.

Refuses a number given twice in a directory, a main directory giving the places of the others itself, a block of
more than 65 533 bytes (the limit of a JPEG segment).

> ⚠️ Put by `Imagick::profileImage( 'exif' , … )`, the block is kept in JPEG, PNG, WebP and HEIC — except **the
> orientation**, which Imagick writes over from the one of the image: set it with `setImageOrientation()`.

### `buildIptcBlock`

```php
buildIptcBlock( array $tags ) : string
```

The texts by tag (`IptcTag`, `<record>#<dataset>`), a list for a tag that repeats. The block announces **UTF-8**
(`IptcTag::CODED_CHARACTER_SET`), so that accents are read back as accents — unless the tags already give their
character set; `[ IptcTag::CODED_CHARACTER_SET => [] ]` announces none. The tags are written record by record.
Refuses a malformed tag and a text of more than 32 767 bytes.

---

## `getImageDimensions`

```php
getImageDimensions( string $file ) : ?array
```

Returns `[ width , height ]` of an image **without decoding its pixels**: Imagick reads its header (`pingImage`),
not its pixels. An image of 30 000 × 30 000 px costs no more memory than a thumbnail — which is what lets a caller
refuse it **before** anything decodes it.

The dimensions are those of the image **upright**: a photo taken in portrait, stored on its side with an EXIF
orientation from 5 to 8, gives its height as its width — the dimensions it shows once turned by
[`orientImage`](#orientimage). For an image of several frames (an animation), the first one is measured.

```php
use function oihana\files\images\getImageDimensions ;

[ $width , $height ] = getImageDimensions( '/tmp/portrait.jpg' ) ?? [ 0 , 0 ] ; // 3000, 4000

getImageDimensions( '/tmp/notes.txt' ) ; // null : not an image
```

| Case | Result |
|---|---|
| missing or unreadable file | `FileException` |
| file Imagick does not read as an image | `null` |

---

## `getSvgDimensions`

```php
getSvgDimensions( string $file ) : ?array
```

Returns `[ width , height ]` of a SVG, as its file tells them. A SVG has no pixels: it is drawn at any size without loss.
These two numbers therefore give its **shape** — how much wider than high it is —, in the units of the drawing.

They are read in this order:

1. the attributes `width` and `height` of the root, when both are there, above zero, in pixels or without a unit;
2. else the last two numbers of the `viewBox`. A percentage, an `em` or a millimetre is not a number of pixels: the
   `viewBox` tells the shape better.

Each side is rounded, and is 1 at least.

```php
use function oihana\files\images\getSvgDimensions ;

getSvgDimensions( '/tmp/logo.svg'  ) ; // [ 246 , 80 ] : <svg viewBox="0 0 246 80">
getSvgDimensions( '/tmp/arrow.svg' ) ; // [ 48  , 48 ] : <svg width="48px" height="48px" viewBox="0 0 24 24">
getSvgDimensions( '/tmp/blank.svg' ) ; // null         : <svg>
```

| Case | Result |
|---|---|
| missing or unreadable file | `FileException` |
| file that is not a SVG | `null` |
| SVG that does not tell its dimensions, or only in millimetres or as a percentage, without a `viewBox` | `null` |
| a side over a million | not taken: the value tells nothing of a drawing |

> 💡 A browser shows a SVG without `width` nor `height` at a size it chooses itself (often 300 px wide): these numbers serve to
> keep a place of the right shape, not to foresee that size.

---

## `getSvgThreats`

```php
getSvgThreats( string $file ) : array
```

Tells **what makes a SVG unsafe**: the code it carries, and what it loads from elsewhere. A SVG is a text a browser
may run. In an `<img>` it runs nothing; opened alone in a tab, or written into a page, it runs its script.

The function reads the file **as a browser does**, with a XML parser: a script written in UTF-16, a `javascript:`
spelt with character references (`&#106;avascript:`) and a code hidden in an entity are all seen. It returns the list
of the reasons found, each once, in alphabetical order — values of [`SvgThreat`](../enums.md#svgthreat). An empty
list: the SVG only draws.

```php
use oihana\files\enums\SvgThreat ;

use function oihana\files\images\getSvgThreats ;

getSvgThreats( '/var/uploads/arrow.svg'   ) ; // [] : shapes and colours
getSvgThreats( '/var/uploads/trapped.svg' ) ; // [ 'event' , 'externalReference' ]
getSvgThreats( '/var/uploads/photo.png'   ) ; // [ 'unreadable' ]

if ( getSvgThreats( $upload ) !== [] )
{
    // refuse the file, and say why
}
```

| Reason | What is reported | Example |
|---|---|---|
| `unreadable` | the file is missing, is not well-formed XML, or its root is not the `svg` of SVG. Nothing else is looked for | a tag left open, a `<svg>` without its namespace, a compressed SVG |
| `doctype` | a `DOCTYPE` that declares something | `<!DOCTYPE svg [ <!ENTITY … > ]>` |
| `processingInstruction` | a processing instruction | `<?xml-stylesheet href="…"?>` |
| `script` | an element `script`, `handler` or `listener`, in any namespace | `<script>`, `<h:script>` |
| `event` | an attribute whose name starts with `on` | `onload`, `onclick`, `onbegin` |
| `foreignContent` | `foreignObject`, any element of HTML, `iframe`, `embed`, `object`, `audio`, `video` | `<foreignObject><p>…</p></foreignObject>` |
| `scriptAddress` | `javascript:`, `vbscript:` or a page in a `data:`, in an attribute or a style; an animation that changes `href` or an event | `href="javascript:…"`, `<set attributeName="href" …>` |
| `externalReference` | an address that leaves the file, in `href`, `src`, `xml:base`, `url(…)`, `image-set(…)` or `@import` | `<image href="https://example.org/a.png"/>`, `fill="url(a.svg#g)"` |

What gives **no reason to refuse**:

- shapes, colours, gradients, masks, filters, transforms;
- an address that stays in the file: `<use href="#arrow"/>`, `fill="url(#gradient)"`;
- a style sheet and a `style` attribute without an outside address;
- an animation that touches neither an address nor an event;
- a picture of pixels written in the `href` of an `image` or of a `feImage`: `data:image/png;base64,…` (PNG, JPEG,
  GIF, WebP);
- the `DOCTYPE` line a drawing program writes, as long as it declares nothing;
- the notes of a drawing program, in their own namespace (`inkscape:`, `sodipodi:`, `rdf:`).

> ⚠️ It is a **refusal**, not a cleaning: the file is never changed. The function does not tell a SVG that is only
> **heavy to draw** (filters by the thousand, references in cascade): limiting its weight is left to the caller. A
> diagram whose texts are HTML (`foreignObject`) is reported, even without a script.

> 💡 It needs the **`dom`** and **`libxml`** extensions, required by `composer.json`, and not `imagick`. The file is
> read whole, in memory: a caller who does not trust its weight checks it first. No address is opened, no other file
> is read, and the function never throws.

To serve a SVG received from a stranger, keep a second barrier too: the header
`Content-Security-Policy: default-src 'none'`, which keeps a script from running when the file is opened alone, and
`X-Content-Type-Options: nosniff`.

---

## `readSvg`

```php
readSvg( string $file ) : ?DOMDocument
```

Reads a SVG as a browser reads it, and returns its document; `null` when the file is missing, is not well-formed XML, or
its root is not the `svg` of SVG. No address is opened, and the function never throws.
[`getSvgThreats`](#getsvgthreats) and [`getSvgDimensions`](#getsvgdimensions) read their file with it.

> ⚠️ It does not tell that the SVG is safe: that is what [`getSvgThreats`](#getsvgthreats) is for.

---

## `orientImage`

```php
orientImage( Imagick $image ) : Imagick
```

A camera often stores a photo **lying on its side**, and writes in the file the move needed to turn it upright (the
EXIF orientation: a mirror, a half turn, a quarter turn…). A browser reads it; a copy made without it comes out on
its side.

The function moves the pixels the way the orientation asks, then marks the image as upright: a second pass does not
turn it twice. An image without an orientation is given back as it is.

| Orientation | Move |
|---|---|
| 1 — `TOPLEFT` | none |
| 2 — `TOPRIGHT` | horizontal mirror |
| 3 — `BOTTOMRIGHT` | half turn |
| 4 — `BOTTOMLEFT` | vertical mirror |
| 5 — `LEFTTOP` | transpose |
| 6 — `RIGHTTOP` | quarter turn clockwise |
| 7 — `RIGHTBOTTOM` | transverse |
| 8 — `LEFTBOTTOM` | quarter turn counter-clockwise |

> 💡 The eight cases are written with operations every version of the extension knows, not with
> `Imagick::autoOrient()`, which some versions lack.

The image is changed in place and returned for chaining.

## `fitImage`

```php
fitImage( Imagick $image , int $boxWidth , ?int $boxHeight = null , string $fit = ImageFit::CONTAIN ) : Imagick
```

Fits the image into a box, in one of the two ways of [`ImageFit`](../enums.md#imagefit):

| Fit | Result |
|---|---|
| `contain` (default) | the whole image, made smaller until it holds in the box, its proportions kept; a box without a height limits the width only |
| `cover` | the box filled: the part of the image with the proportions of the box is cut around the center, then made smaller; a box without a height is a square |

```php
use oihana\files\enums\ImageFit ;

$image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ;   // 4032 × 3024

fitImage( clone $image , 640 ) ;                    // 640 × 480
fitImage( clone $image , 160 , 160 , ImageFit::COVER ) ; // 160 × 160, the center of the photo
```

An image is **never made larger**: one that already holds in the box is given back untouched. The reduction uses
the Lanczos filter, the one of a sharp reduction. Turn the image upright before ([`orientImage`](#orientimage)): the
box is read on the image as it is stored. The image is changed in place — its current frame only — and returned for
chaining.

## `fitDimensions`

```php
fitDimensions( int $width , int $height , int $boxWidth , ?int $boxHeight = null , string $fit = ImageFit::CONTAIN ) : array
```

The arithmetic of [`fitImage`](#fitimage) alone: the width and the height of an image once fitted, **without the
image**. A list of copies can tell their sizes without opening a single file.

```php
fitDimensions( 4032 , 3024 , 640 ) ;                        // [ 640 , 480 ]
fitDimensions( 4032 , 3024 , 160 , 160 , ImageFit::COVER ) ; // [ 160 , 160 ]
fitDimensions( 120 , 90 , 640 ) ;                           // [ 120 , 90 ] — never larger
fitDimensions( 120 , 90 , 160 , 160 , ImageFit::COVER ) ;    // [ 90 , 90 ] — the proportions of the box
```

Each side is one pixel at least. A size that is zero or negative, or an unknown fit, throws an
`InvalidArgumentException`.

## `imageHasAlpha`

```php
imageHasAlpha( Imagick $image ) : bool
```

Tells whether the image has **transparency**: an alpha channel where one pixel at least is not fully opaque. An alpha
channel alone is not enough — many PNG files carry one where everything is opaque. The format of a copy hangs on it:
a transparent image needs a format that keeps transparency (PNG, WebP), where a JPEG would paint it black or white.

---

## `stripImageMetadata`

```php
stripImageMetadata( Imagick $image , bool $keepColorProfile = true ) : Imagick
```

Removes the **EXIF, XMP, IPTC** data and the comments — the **GPS position** among them, which must never leave
with a served copy.

Keeps the **color profile** (ICC) by default. `Imagick::stripImage()` alone removes it too: a photo taken in a wide
color space (Display P3, the one of recent phones) is then shown with dull colors. `false` removes everything, the
profile included.

The image is changed in place and returned for chaining.

---

## `writeImage`

```php
writeImage( Imagick $image , string $file , array $options = [] ) : string
```

Encodes the image in memory, then writes it through [`writeFileAtomic`](../files/creation.md): a temporary file in
the same directory, renamed over the destination. A reader sees the former file or the new one, never a
half-written file. The directory is created when it is missing. Returns the written path.

**The hidden data are removed by default**: for a copy to keep the position, it must be asked for. The image given
is not touched: the work is done on a copy.

| Option (`WriteImageOption`) | Default | Effect |
|---|---|---|
| `FORMAT` | `webp` | the output format, a value of `ImageFormat` |
| `QUALITY` | `80` | the compression quality, from 1 to 100 |
| `STRIP` | `true` | remove the hidden data before writing |
| `KEEP_COLOR_PROFILE` | `true` | keep the color profile while removing them |
| `PERMISSIONS` | `0644` | the permissions of the written file |

```php
writeImage( $image , '/var/cache/photos/photo-640.jpg' ,
[
    WriteImageOption::FORMAT  => ImageFormat::JPG ,
    WriteImageOption::QUALITY => 70 ,
]) ;
```

| Error | Exception |
|---|---|
| an empty format, a quality outside 1 to 100 or not an integer | `InvalidArgumentException` — nothing is written |
| a format Imagick does not know | `ImagickException` — nothing is written |
| a file or a directory that cannot be written | `FileException`, `DirectoryException` |
