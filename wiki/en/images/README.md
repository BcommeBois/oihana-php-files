# Images — `oihana\files\images`

Three functions to make the **copy of an image** that is served: turn it upright, remove its hidden data, write it
to the disk. They work on an `Imagick` object already open: reading the original and choosing the size are left to
the caller. A fourth, `getImageDimensions`, measures a file before any decoding. The fifth function of the folder, `getImageMimeType`, is described in [mime.md](../files/mime.md#getimagemimetype).

> 💡 They need the **`imagick`** extension, declared under `suggest` in `composer.json`: an application that does
> not touch images does not have to install it.

| Function | Role |
|---|---|
| [`getImageDimensions`](#getimagedimensions) | reads the width and the height upright, without decoding the image |
| [`orientImage`](#orientimage) | turns the image upright, as the orientation written by the camera asks |
| [`stripImageMetadata`](#stripimagemetadata) | removes the hidden data (position, camera, date), keeps the color profile |
| [`writeImage`](#writeimage) | writes the image in a format and a quality, never leaving a half-written file |

## The path of a copy

```php
use oihana\files\enums\ImageFormat ;
use oihana\files\enums\WriteImageOption ;

use function oihana\files\images\orientImage ;
use function oihana\files\images\writeImage ;

$image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ; // upright
$image->thumbnailImage( 640 , 0 ) ;                                // 640 px wide

writeImage( $image , '/var/cache/photos/photo-640.webp' ) ;        // WebP, no position, no camera
```

The original is not touched: it keeps all the camera wrote in it. Only the copy is cleaned.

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
