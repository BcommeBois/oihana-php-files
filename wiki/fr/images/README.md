# Images — `oihana\files\images`

Trois fonctions pour fabriquer la **copie d'une image** qu'on sert : la redresser, retirer ses données cachées,
l'écrire sur le disque. Elles travaillent sur un objet `Imagick` déjà ouvert : lire l'original et choisir la taille
restent à l'appelant. Une quatrième, `getImageDimensions`, mesure un fichier avant tout décodage. La cinquième fonction du dossier, `getImageMimeType`, est décrite dans [mime.md](../files/mime.md#getimagemimetype).

> 💡 Elles demandent l'extension **`imagick`**, déclarée en `suggest` dans `composer.json` : une application qui
> ne touche pas aux images n'a pas à l'installer.

| Fonction | Rôle |
|---|---|
| [`getImageDimensions`](#getimagedimensions) | lit la largeur et la hauteur d'aplomb, sans décoder l'image |
| [`orientImage`](#orientimage) | redresse l'image selon l'orientation écrite par l'appareil photo |
| [`stripImageMetadata`](#stripimagemetadata) | retire les données cachées (position, appareil, date), garde le profil de couleur |
| [`writeImage`](#writeimage) | écrit l'image dans un format et une qualité, sans jamais laisser un fichier à moitié écrit |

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
