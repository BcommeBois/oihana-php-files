# Images — `oihana\files\images`

Trois fonctions pour fabriquer la **copie d'une image** qu'on sert : la redresser, retirer ses données cachées,
l'écrire sur le disque. Elles travaillent sur un objet `Imagick` déjà ouvert : lire l'original et choisir la taille
restent à l'appelant. Une quatrième, `getImageDimensions`, mesure un fichier avant tout décodage ; `readImageData` lit ce que la photo dit d'elle-même — position, date, appareil, auteur, légende ([plus bas](#les-données-de-la-photo)). La cinquième fonction du dossier, `getImageMimeType`, est décrite dans [mime.md](../files/mime.md#getimagemimetype).

> 💡 Elles demandent l'extension **`imagick`**, déclarée en `suggest` dans `composer.json` : une application qui
> ne touche pas aux images n'a pas à l'installer.

| Fonction | Rôle |
|---|---|
| [`getImageDimensions`](#getimagedimensions) | lit la largeur et la hauteur d'aplomb, sans décoder l'image |
| [`orientImage`](#orientimage) | redresse l'image selon l'orientation écrite par l'appareil photo |
| [`stripImageMetadata`](#stripimagemetadata) | retire les données cachées (position, appareil, date), garde le profil de couleur |
| [`writeImage`](#writeimage) | écrit l'image dans un format et une qualité, sans jamais laisser un fichier à moitié écrit |
| [`readImageData`](#readimagedata) | lit la position, la date de prise de vue, l'appareil, l'auteur, la légende et les mots-clés |
| [`readExifProfile`](#readexifprofile) | lit les entrées d'un bloc EXIF, octet par octet |
| [`exifDegrees`](#exifdegrees), [`exifDateTime`](#exifdatetime) | une coordonnée et une date EXIF, en degrés décimaux et en ISO 8601 |
| [`buildExifProfile`](#buildexifprofile), [`buildIptcBlock`](#buildiptcblock) | écrivent un bloc EXIF (entrées `ExifEntry`) et un bloc IPTC |

## Le chemin d'une copie

```php
use oihana\files\enums\ImageFormat ;
use oihana\files\enums\WriteImageOption ;

use function oihana\files\images\orientImage ;
use function oihana\files\images\writeImage ;

$image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ; // debout
$image->thumbnailImage( 640 , 0 ) ;                                // 640 px de large

writeImage( $image , '/var/cache/photos/photo-640.webp' ) ;        // WebP, sans position ni appareil
```

L'original n'est pas touché : il garde tout ce que l'appareil y a écrit. Seule la copie est nettoyée.

---

## Les données de la photo

Ce qu'une photo dit d'elle-même, à côté de ses pixels : où et quand elle a été prise, avec quel appareil, par qui,
ce qu'elle montre. Une image seulement **sondée** (`Imagick::pingImage()`) les porte : rien n'est décodé.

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

Lit le bloc **EXIF** (par [`readExifProfile`](#readexifprofile)) et le bloc **IPTC** (par `iptcparse()`, de PHP) :

| Donnée | D'où |
|---|---|
| la position — latitude, longitude, altitude | EXIF, répertoire GPS ; entière ou pas du tout : une latitude au-delà de 90°, une longitude au-delà de 180°, ou l'une sans l'autre, ne donnent aucune position |
| la date de prise de vue | EXIF, en ISO 8601, avec son décalage quand l'appareil l'a écrit ([`exifDateTime`](#exifdatetime)) |
| l'appareil — marque, modèle | EXIF |
| l'auteur, le droit d'auteur, la légende | l'IPTC d'abord, puis l'EXIF : l'EXIF les écrit en ASCII, l'IPTC garde les accents |
| les mots-clés | IPTC seulement, chacun une fois |
| l'orientation, de 1 à 8 | EXIF |

Un texte est rogné, un texte vide est `null` ; un texte qui n'est pas en UTF-8 est lu en Latin-1, l'encodage des
appareils et des logiciels anciens. L'image n'est pas modifiée.

### `ImageData`

La valeur rendue, en lecture seule : `latitude`, `longitude`, `altitude`, `dateCreated`, `make`, `model`, `author`,
`copyright`, `caption`, `keywords` (une liste), `orientation`. Une donnée absente ou illisible est `null`.

| Méthode | Renvoie |
|---|---|
| `hasLocation()` | si la photo donne sa position |
| `isTurned()` | si la photo est couchée (orientation 5 à 8) : sa largeur et sa hauteur s'échangent une fois redressée |

### `readExifProfile`

```php
readExifProfile( string $profile ) : array
```

Lit un bloc EXIF octet par octet — le répertoire principal, puis ceux de la photo et de la position qu'il désigne —,
dans les deux ordres d'octets (`II`, `MM`), avec ou sans son en-tête `Exif\0\0`. Rend les entrées par répertoire
(`ExifDirectory`), puis par numéro (`ExifTag`) :

```php
$exif = readExifProfile( $image->getImageProfile( 'exif' ) ) ;

$exif[ ExifDirectory::MAIN ][ ExifTag::MAKE ] ;        // 'Fictive'
$exif[ ExifDirectory::GPS  ][ ExifTag::GPS_LATITUDE ] ; // [ 43.0 , 36.0 , 16.92 ]
```

> 💡 Imagick donne aussi les valeurs EXIF en propriétés (`getImageProperties( 'exif:*' )`), mais en perd en route :
> un octet sort en point — une altitude au-dessus et une au-dessous du niveau de la mer se lisent pareil —, un
> caractère hors ASCII aussi.

Un texte sort en chaîne sans son NUL final, un nombre en entier, une fraction en décimal (`null` quand son
dénominateur est nul), plusieurs nombres en liste. Une entrée qui pointe hors du bloc, ou d'un type inconnu, est
laissée de côté : un bloc abîmé donne ce qu'il peut, jamais une erreur.

### `exifDegrees`

```php
exifDegrees( mixed $value , mixed $side ) : ?float
```

Degrés, minutes, secondes et leur côté (`CompassPoint`) → degrés décimaux ; le sud et l'ouest sont négatifs.
`exifDegrees( [ 1.0 , 26.0 , 39.12 ] , 'W' )` rend `-1.4442`.

### `exifDateTime`

```php
exifDateTime( mixed $date , mixed $offset = null ) : ?string
```

`'2026:05:14 10:32:07'` et `'+02:00'` → `'2026-05-14T10:32:07+02:00'`. Une date qui n'en est pas une
(`0000:00:00 00:00:00`, un 31 février) rend `null` ; un décalage qui n'est pas `±HH:MM` est laissé de côté.

---

## Écrire les données d'une photo

PHP lit un bloc EXIF (`exif_read_data()`) mais n'en écrit aucun ; il glisse un bloc IPTC dans un JPEG
(`iptcembed()`) mais ne le fabrique pas. Ces deux fonctions font l'autre moitié : inscrire une légende, un auteur, un
droit d'auteur dans une image remise à un tiers, corriger une date, fabriquer une photo d'essai.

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

$jpeg = iptcembed( buildIptcBlock( [ IptcTag::CAPTION => 'Façade nord' , IptcTag::KEYWORDS => [ 'cladding' ] ] ) , '/var/uploads/photo.jpg' ) ;
```

### `ExifEntry`

Une entrée d'un bloc EXIF : son numéro (`ExifTag`), son type (`ExifType`), ses valeurs. Trois constructeurs :
`ExifEntry::text( $tag , $text )`, `ExifEntry::numbers( $tag , $type , [ … ] )` (octets, courts, longs, longs
signés), `ExifEntry::fractions( $tag , [ [ numérateur , dénominateur ] , … ] , $signed )`.

Une entrée est **vérifiée à sa création** — un numéro de 0 à 65535, un type connu, un texte sans NUL, des nombres dans
leur type, aucun dénominateur nul, au moins une valeur — et refusée par une `InvalidArgumentException` : un bloc
n'est jamais écrit faux.

### `buildExifProfile`

```php
buildExifProfile( array $main , array $photo = [] , array $gps = [] , bool $littleEndian = false ) : string
```

Écrit le bloc que [`readExifProfile`](#readexifprofile) relit : son en-tête `Exif\0\0`, puis les octets TIFF, en
`MM` ou en `II`. La place des répertoires de la photo et de la position est écrite par la fonction ; un répertoire
vide n'est pas écrit ; les entrées sont rangées dans l'ordre de leurs numéros, comme le TIFF le demande.

Refuse un numéro donné deux fois dans un répertoire, un répertoire principal qui donne lui-même la place des autres,
un bloc de plus de 65 533 octets (la limite d'un segment JPEG).

> ⚠️ Posé par `Imagick::profileImage( 'exif' , … )`, le bloc est gardé en JPEG, PNG, WebP et HEIC — sauf
> **l'orientation**, qu'Imagick réécrit d'après celle de l'image : elle se règle par `setImageOrientation()`.

### `buildIptcBlock`

```php
buildIptcBlock( array $tags ) : string
```

Les textes par balise (`IptcTag`, `<record>#<dataset>`), une liste pour une balise qui se répète. Le bloc annonce
l'**UTF-8** (`IptcTag::CODED_CHARACTER_SET`), pour que les accents se relisent en accents — sauf si les balises donnent
déjà leur jeu de caractères ; `[ IptcTag::CODED_CHARACTER_SET => [] ]` n'en annonce aucun. Les balises sont écrites
enregistrement par enregistrement. Refuse une balise mal formée et un texte de plus de 32 767 octets.

---

## `getImageDimensions`

```php
getImageDimensions( string $file ) : ?array
```

Rend `[ largeur , hauteur ]` d'une image **sans décoder ses pixels** : Imagick lit son en-tête (`pingImage`), pas
ses pixels. Une image de 30 000 × 30 000 px ne coûte pas plus de mémoire qu'une vignette — c'est ce qui permet de la
refuser **avant** que quoi que ce soit la décode.

Les dimensions sont celles de l'image **d'aplomb** : une photo prise en portrait, rangée couchée avec une orientation
EXIF de 5 à 8, rend sa hauteur comme largeur — les dimensions qu'elle montre une fois redressée par
[`orientImage`](#orientimage). Pour une image à plusieurs vues (une animation), la première est mesurée.

```php
use function oihana\files\images\getImageDimensions ;

[ $width , $height ] = getImageDimensions( '/tmp/portrait.jpg' ) ?? [ 0 , 0 ] ; // 3000, 4000

getImageDimensions( '/tmp/notes.txt' ) ; // null : pas une image
```

| Cas | Résultat |
|---|---|
| fichier absent ou illisible | `FileException` |
| fichier qu'Imagick ne lit pas comme une image | `null` |

---

## `orientImage`

```php
orientImage( Imagick $image ) : Imagick
```

Un appareil photo enregistre souvent la photo **couchée** et écrit dans le fichier le geste qu'il faut pour la
redresser (l'orientation EXIF : miroir, demi-tour, quart de tour…). Un navigateur le lit ; une copie fabriquée sans
en tenir compte sort couchée.

La fonction déplace les pixels comme l'orientation le demande, puis note l'image comme « droite » : un second
passage ne la tourne pas deux fois. Une image sans orientation est rendue telle quelle.

| Orientation | Geste |
|---|---|
| 1 — `TOPLEFT` | aucun |
| 2 — `TOPRIGHT` | miroir horizontal |
| 3 — `BOTTOMRIGHT` | demi-tour |
| 4 — `BOTTOMLEFT` | miroir vertical |
| 5 — `LEFTTOP` | transposition |
| 6 — `RIGHTTOP` | quart de tour dans le sens des aiguilles |
| 7 — `RIGHTBOTTOM` | transversale |
| 8 — `LEFTBOTTOM` | quart de tour dans l'autre sens |

> 💡 Les huit cas sont écrits avec des opérations que toutes les versions de l'extension connaissent, et non avec
> `Imagick::autoOrient()`, absente de certaines.

L'image est modifiée sur place et rendue pour l'enchaînement.

---

## `stripImageMetadata`

```php
stripImageMetadata( Imagick $image , bool $keepColorProfile = true ) : Imagick
```

Retire les données **EXIF, XMP, IPTC** et les commentaires — dont la **position GPS**, qui ne doit jamais partir
avec une copie servie.

Garde par défaut le **profil de couleur** (ICC). `Imagick::stripImage()` seul l'enlève aussi : une photo prise dans
un espace de couleur large (Display P3, celui des téléphones récents) est alors affichée aux couleurs ternes.
`false` retire tout, profil compris.

L'image est modifiée sur place et rendue pour l'enchaînement.

---

## `writeImage`

```php
writeImage( Imagick $image , string $file , array $options = [] ) : string
```

Encode l'image en mémoire, puis l'écrit par [`writeFileAtomic`](../files/creation.md) : un fichier temporaire dans
le même dossier, renommé sur la destination. Un lecteur voit l'ancien fichier ou le nouveau, jamais un fichier à
moitié écrit. Le dossier est créé s'il manque. Rend le chemin écrit.

**Les données cachées sont retirées par défaut** : pour qu'une copie garde la position, il faut le demander. L'image
passée n'est pas touchée : le travail se fait sur une copie.

| Option (`WriteImageOption`) | Défaut | Effet |
|---|---|---|
| `FORMAT` | `webp` | le format de sortie, une valeur de `ImageFormat` |
| `QUALITY` | `80` | la qualité de compression, de 1 à 100 |
| `STRIP` | `true` | retirer les données cachées avant l'écriture |
| `KEEP_COLOR_PROFILE` | `true` | garder le profil de couleur en les retirant |
| `PERMISSIONS` | `0644` | les droits du fichier écrit |

```php
writeImage( $image , '/var/cache/photos/photo-640.jpg' ,
[
    WriteImageOption::FORMAT  => ImageFormat::JPG ,
    WriteImageOption::QUALITY => 70 ,
]) ;
```

| Erreur | Exception |
|---|---|
| format vide, qualité hors de 1 à 100 ou non entière | `InvalidArgumentException` — rien n'est écrit |
| format inconnu d'Imagick | `ImagickException` — rien n'est écrit |
| fichier ou dossier impossible à écrire | `FileException`, `DirectoryException` |
