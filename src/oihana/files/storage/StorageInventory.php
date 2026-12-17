<?php

namespace oihana\files\storage ;

use InvalidArgumentException ;

use oihana\files\exceptions\StorageException ;

/**
 * A storage that can tell what it keeps and how much room it has left.
 *
 * Beside {@see Storage}, not inside it : a driver that cannot list its keys or measure its medium (an object
 * storage without a listing, a remote server) implements `Storage` alone, and a caller that checks a storage
 * asks first whether it is an inventory.
 *
 * @example
 * ```php
 * use oihana\files\storage\DiskStorage ;
 * use oihana\files\storage\StorageInventory ;
 *
 * use function oihana\files\formatFileSize ;
 *
 * $storage = new DiskStorage( '/srv/library/storage' ) ;
 *
 * if ( $storage instanceof StorageInventory )
 * {
 *     echo formatFileSize( $storage->freeBytes() ?? 0 ) ; // e.g. "185.3 GB"
 *
 *     foreach ( $storage->keys() as $key )
 *     {
 *         // every key the storage keeps, one at a time
 *     }
 * }
 * ```
 *
 * @package oihana\files\storage
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
interface StorageInventory
{
    /**
     * The room left on the medium of the storage, in bytes.
     *
     * @return int|null Null when it cannot be known.
     */
    public function freeBytes() :?int ;

    /**
     * Every key the storage keeps, one at a time.
     *
     * A generator, never the whole list in memory : a storage may keep millions of files. Only what
     * {@see Storage::has()} finds is given — a temporary file, or a file that is not filed under its hash, is not
     * a key.
     *
     * @return iterable<string> The SHA-256 hashes.
     *
     * @throws StorageException When the storage cannot be read.
     */
    public function keys() :iterable ;

    /**
     * When the content of a key was stored.
     *
     * A stored content is never modified : this is the moment it was put.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return int|null A Unix timestamp, or null when the key holds nothing.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     */
    public function modified( string $key ) :?int ;

    /**
     * The size of the medium of the storage, in bytes.
     *
     * @return int|null Null when it cannot be known.
     */
    public function totalBytes() :?int ;
}
