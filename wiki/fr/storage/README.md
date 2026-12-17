# Stockage — `oihana\files\storage`

Ranger des fichiers **par leur empreinte** et les relire, derrière une interface : le code qui range ne sait pas où
les octets vivent. Le premier pilote est le disque local ; un autre lieu (stockage objet, serveur distant) sera une
classe de plus derrière la même interface.

| Élément | Rôle |
|---|---|
| [`hashPath`](#hashpath) | le chemin relatif d'un fichier rangé par son empreinte SHA-256 |
| [`Storage`](#storage) | l'interface : ranger, savoir, ouvrir, mesurer, retirer |
| [`DiskStorage`](#diskstorage) | le pilote sur un disque local |
| [`StorageInventory`](#storageinventory) | l'interface d'à côté : lister les clés, dater un contenu, mesurer la place |
| `StorageException` | toute erreur d'un stockage (`oihana\files\exceptions`, fille de `FileException`) |

## Pourquoi ranger par empreinte

- **Un contenu, une copie** : deux fichiers identiques n'occupent la place qu'une fois.
- **Un fichier rangé ne change jamais** : ce qui est rangé sous une clé y reste tel quel jusqu'à son retrait. Une
  sauvegarde ne copie que les nouveaux fichiers.
- **Aucun nom venu d'un client** n'atteint le disque, et **aucune extension** : un fichier rangé n'est jamais exécuté
  ni servi selon son nom.

---

## `hashPath`

```php
hashPath( string $hash ) : string
```

Les deux premières paires de caractères de l'empreinte deviennent deux niveaux de dossiers : aucun dossier ne
dépasse 65 536 entrées à un niveau.

```php
use function oihana\files\storage\hashPath ;

hashPath( 'b50d…' ) ; // 'b5/0d/b50d…'
```

Tout ce qui n'est pas 64 caractères hexadécimaux en minuscules lève une `InvalidArgumentException` : `../`, une
empreinte MD5, des majuscules.

---

## `Storage`

| Méthode | Rend | Lève |
|---|---|---|
| `put( $key , $file )` | `true` si le fichier est rangé, `false` si la clé avait déjà un contenu (laissé tel quel) | `StorageException` si le fichier ne se lit pas ou ne se range pas |
| `has( $key )` | `bool` | — |
| `open( $key )` | un flux en lecture binaire, à fermer par l'appelant | `StorageException` si la clé est vide |
| `size( $key )` | la taille en octets | `StorageException` si la clé est vide |
| `path( $key )` | le chemin local, ou `null` si la clé est vide ou si le stockage ne garde pas de fichier local | — |
| `delete( $key )` | `true` si le contenu est retiré, `false` si la clé était vide | `StorageException` si le retrait échoue |

Toutes lèvent une `InvalidArgumentException` pour une clé qui n'est pas une empreinte SHA-256.

**La clé est l'empreinte du contenu, et le stockage ne la vérifie pas** : l'appelant l'a calculée
([`fileChecksum`](../files/integrity.md)), et le stockage ne relit pas un gros fichier pour rien. **Le fichier donné
à `put()` n'est ni déplacé ni effacé** : c'est l'appelant qui l'a créé, c'est lui qui l'efface.

`path()` sert à un serveur web qui envoie un fichier par son chemin sans que PHP le lise (`X-Accel-Redirect` chez
nginx) ; un stockage sans fichier local rend `null`, et l'appelant passe par `open()`.

---

## `DiskStorage`

```php
new DiskStorage( string $root , int $directoryPermissions = 02770 , int $filePermissions = 0440 )
```

Le contenu de la clé `abcd…` vit dans `<racine>/ab/cd/abcd…`. **La racine doit exister** (`DirectoryException`
sinon) : le stockage crée ce qui est dessous, jamais la racine elle-même — c'est l'installation qui la crée et
choisit son propriétaire.

```php
use oihana\files\storage\DiskStorage ;

use function oihana\files\fileChecksum ;

$storage = new DiskStorage( '/srv/library/storage' ) ;

$key = fileChecksum( '/tmp/poster.webp' ) ;

$storage->put( $key , '/tmp/poster.webp' ) ; // true  : rangé dans /srv/library/storage/ab/cd/abcd…
$storage->put( $key , '/tmp/poster.webp' ) ; // false : déjà là, laissé tel quel

$stream = $storage->open( $key ) ;
fpassthru( $stream ) ;
fclose( $stream ) ;
```

**Entier ou absent.** Le fichier est copié dans un fichier caché de son dossier, puis **lié** sous sa clé : un lien
ne remplace jamais un fichier, donc un contenu rangé n'est jamais réécrit, même quand deux processus rangent le même
fichier au même instant. Le fichier caché est toujours effacé, que le rangement réussisse ou non.

**Les droits** sont posés par `chmod` après la création : l'`umask` du processus ne décide de rien.

| Quoi | Défaut | Sens |
|---|---|---|
| un dossier créé | `02770` | tout pour le propriétaire et le groupe, rien pour les autres ; le bit setgid fait que tout ce qui se crée dessous appartient au groupe de la racine, quel que soit le processus qui le crée |
| un fichier rangé | `0440` | lecture seule, même pour son propriétaire |

Retirer un fichier demande d'écrire dans son dossier, pas dans le fichier : `delete()` marche avec `0440`.

> 💡 Deux comptes qui rangent dans le même stockage — un serveur web et une tâche planifiée, par exemple — partagent
> un groupe : la racine appartient à ce groupe, avec le bit setgid (`chmod 2770`), et les deux y rangent et y lisent.

---

## `StorageInventory`

Une seconde interface, **à côté** de `Storage` : ce que le stockage garde, et la place qui lui reste. Un pilote qui ne
sait pas lister ses clés ou mesurer son support (un stockage objet sans liste, un serveur distant) n'implémente que
`Storage` ; l'appelant demande d'abord `$storage instanceof StorageInventory`.

| Méthode | Rend | Lève |
|---|---|---|
| `keys()` | chaque clé gardée, une à une (un générateur : jamais toute la liste en mémoire) | `StorageException` si un dossier ne se lit pas |
| `modified( $key )` | l'heure où le contenu a été rangé (horodatage Unix), ou `null` si la clé est vide | `InvalidArgumentException` pour une clé qui n'est pas une empreinte |
| `freeBytes()` | la place libre du support, en octets, ou `null` si elle ne se sait pas | — |
| `totalBytes()` | la taille du support, en octets, ou `null` si elle ne se sait pas | — |

```php
use oihana\files\storage\DiskStorage ;
use oihana\files\storage\StorageInventory ;

use function oihana\files\formatFileSize ;

$storage = new DiskStorage( '/srv/library/storage' ) ;

if ( $storage instanceof StorageInventory )
{
    echo formatFileSize( $storage->freeBytes() ?? 0 ) ; // par exemple "185.3 GB"

    foreach ( $storage->keys() as $key )
    {
        $since = time() - ( $storage->modified( $key ) ?? time() ) ; // depuis combien de secondes il est rangé
    }
}
```

**`DiskStorage` est un inventaire.** `keys()` parcourt `<racine>/ab/cd/` dans l'ordre des empreintes et ne rend un nom
que s'il est une empreinte rangée là où `hashPath()` la met : le fichier caché d'un rangement en cours, ou un fichier
posé à la main, n'est pas une clé — ce que `keys()` saute, `has()` ne le trouve pas non plus. `modified()` lit l'heure
du fichier : un contenu rangé ne change jamais, c'est l'heure de son rangement. `freeBytes()` et `totalBytes()` mesurent
le disque de la racine (`disk_free_space()`, `disk_total_space()`).

> 💡 Un fichier qu'aucune fiche ne tient n'est pas forcément perdu : le rangement range le fichier **puis** l'appelant
> écrit sa fiche. Avant d'effacer un tel fichier, attendre que `modified()` soit assez ancien.

---

## Voir aussi

- [Intégrité](../files/integrity.md) — `fileChecksum`, pour calculer la clé.
- [Système](../files/system.md#formatfilesize) — `formatFileSize`, pour écrire une taille en octets de façon lisible (`1.18 MB`).
- [MIME et validation](../files/mime.md#matchesmimetype) — `matchesMimeType`, pour vérifier un type avant de ranger.
- [Images](../images/README.md#getimagedimensions) — `getImageDimensions`, pour refuser une image trop grande avant de la décoder.
- [Exceptions](../exceptions.md) — `StorageException`.
