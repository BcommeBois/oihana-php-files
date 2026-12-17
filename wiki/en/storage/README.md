# Storage — `oihana\files\storage`

Store files **by their hash** and read them back, behind an interface: the code that stores does not know where the
bytes live. The first driver is the local disk; another place (object storage, remote server) will be one more
class behind the same interface.

| Element | Role |
|---|---|
| [`hashPath`](#hashpath) | the relative path of a file stored by its SHA-256 hash |
| [`Storage`](#storage) | the interface: store, know, open, measure, remove |
| [`DiskStorage`](#diskstorage) | the driver on a local disk |
| [`StorageInventory`](#storageinventory) | the interface beside it: list the keys, date a content, measure the room |
| `StorageException` | any error of a storage (`oihana\files\exceptions`, child of `FileException`) |

## Why store by hash

- **One content, one copy**: two identical files take the space once.
- **A stored file never changes**: what is stored under a key stays as it is until it is removed. A backup copies
  only the new files.
- **No name coming from a client** reaches the disk, and **no extension**: a stored file is never executed nor
  served according to its name.

---

## `hashPath`

```php
hashPath( string $hash ) : string
```

The first two pairs of characters of the hash become two levels of directories: no directory holds more than 65 536
entries at one level.

```php
use function oihana\files\storage\hashPath ;

hashPath( 'b50d…' ) ; // 'b5/0d/b50d…'
```

Anything that is not 64 lowercase hexadecimal characters throws an `InvalidArgumentException`: `../`, an MD5 hash,
uppercase letters.

---

## `Storage`

| Method | Returns | Throws |
|---|---|---|
| `put( $key , $file )` | `true` when the file is stored, `false` when the key already held a content (left as it is) | `StorageException` when the file cannot be read or stored |
| `has( $key )` | `bool` | — |
| `open( $key )` | a stream in binary read mode, closed by the caller | `StorageException` when the key holds nothing |
| `size( $key )` | the size in bytes | `StorageException` when the key holds nothing |
| `path( $key )` | the local path, or `null` when the key holds nothing or the storage keeps no local file | — |
| `delete( $key )` | `true` when the content is removed, `false` when the key held nothing | `StorageException` when the removal fails |

All of them throw an `InvalidArgumentException` for a key that is not a SHA-256 hash.

**The key is the hash of the content, and the storage does not check it**: the caller computed it
([`fileChecksum`](../files/integrity.md)), and the storage does not read a large file again for nothing. **The file
given to `put()` is neither moved nor removed**: the caller created it, the caller removes it.

`path()` serves a web server that sends a file by its path without PHP reading it (`X-Accel-Redirect` with nginx); a
storage without a local file returns `null`, and the caller goes through `open()`.

---

## `DiskStorage`

```php
new DiskStorage( string $root , int $directoryPermissions = 02770 , int $filePermissions = 0440 )
```

The content of the key `abcd…` lives in `<root>/ab/cd/abcd…`. **The root must exist** (`DirectoryException`
otherwise): the storage creates what is below it, never the root itself — the installation creates it and chooses
its owner.

```php
use oihana\files\storage\DiskStorage ;

use function oihana\files\fileChecksum ;

$storage = new DiskStorage( '/srv/library/storage' ) ;

$key = fileChecksum( '/tmp/poster.webp' ) ;

$storage->put( $key , '/tmp/poster.webp' ) ; // true  : stored in /srv/library/storage/ab/cd/abcd…
$storage->put( $key , '/tmp/poster.webp' ) ; // false : already there, left as it is

$stream = $storage->open( $key ) ;
fpassthru( $stream ) ;
fclose( $stream ) ;
```

**Whole or absent.** The file is copied into a hidden file of its directory, then **linked** under its key: a link
never replaces a file, so a stored content is never written over, even when two processes store the same file at the
same time. The hidden file is always removed, whether the storing succeeds or not.

**The rights** are set by `chmod` after the creation: the `umask` of the process decides nothing.

| What | Default | Meaning |
|---|---|---|
| a created directory | `02770` | everything for the owner and the group, nothing for the others; the setgid bit makes all that is created below it belong to the group of the root, whatever the process that creates it |
| a stored file | `0440` | read-only, even for its owner |

Removing a file needs to write in its directory, not in the file: `delete()` works with `0440`.

> 💡 Two accounts that store in the same storage — a web server and a scheduled task, for instance — share a group:
> the root belongs to that group, with the setgid bit (`chmod 2770`), and both store and read there.

---

## `StorageInventory`

A second interface, **beside** `Storage`: what the storage keeps, and the room it has left. A driver that cannot list
its keys or measure its medium (an object storage without a listing, a remote server) implements `Storage` alone; the
caller asks first `$storage instanceof StorageInventory`.

| Method | Returns | Throws |
|---|---|---|
| `keys()` | every key kept, one at a time (a generator: never the whole list in memory) | `StorageException` when a directory cannot be read |
| `modified( $key )` | when the content was stored (a Unix timestamp), or `null` when the key holds nothing | `InvalidArgumentException` for a key that is not a hash |
| `freeBytes()` | the room left on the medium, in bytes, or `null` when it cannot be known | — |
| `totalBytes()` | the size of the medium, in bytes, or `null` when it cannot be known | — |

```php
use oihana\files\storage\DiskStorage ;
use oihana\files\storage\StorageInventory ;

use function oihana\files\formatFileSize ;

$storage = new DiskStorage( '/srv/library/storage' ) ;

if ( $storage instanceof StorageInventory )
{
    echo formatFileSize( $storage->freeBytes() ?? 0 ) ; // e.g. "185.3 GB"

    foreach ( $storage->keys() as $key )
    {
        $since = time() - ( $storage->modified( $key ) ?? time() ) ; // how many seconds it has been stored
    }
}
```

**`DiskStorage` is an inventory.** `keys()` walks `<root>/ab/cd/` in the order of the hashes and gives a name only when
it is a hash filed where `hashPath()` puts it: the hidden file of a store in progress, or a file put there by hand, is
not a key — what `keys()` skips, `has()` does not find either. `modified()` reads the time of the file: a stored content
never changes, so it is the time it was stored. `freeBytes()` and `totalBytes()` measure the disk of the root
(`disk_free_space()`, `disk_total_space()`).

> 💡 A file no record holds is not always lost: the storage stores the file **then** the caller writes its record.
> Before removing such a file, wait until `modified()` is old enough.

---

## See also

- [Integrity](../files/integrity.md) — `fileChecksum`, to compute the key.
- [System](../files/system.md#formatfilesize) — `formatFileSize`, to write a size in bytes so that it reads (`1.18 MB`).
- [MIME and validation](../files/mime.md#matchesmimetype) — `matchesMimeType`, to check a type before storing.
- [Images](../images/README.md#getimagedimensions) — `getImageDimensions`, to refuse a too large image before decoding it.
- [Exceptions](../exceptions.md) — `StorageException`.
