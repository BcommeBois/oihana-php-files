<?php

namespace oihana\files\storage ;

use InvalidArgumentException ;

use oihana\enums\Char ;
use oihana\files\exceptions\DirectoryException ;
use oihana\files\exceptions\StorageException ;

use function oihana\files\assertDirectory ;

/**
 * A storage on a local disk : the content of a key is a file under a root directory, filed by its hash.
 *
 * The content of the key `abcd…` lives in `<root>/ab/cd/abcd…` (see {@see hashPath()}). A file is stored
 * whole or not at all : it is copied into a hidden temporary file of its directory, then linked under its
 * key — a link never replaces a file, so a content already stored is never written over, even when two
 * processes store the same file at the same time.
 *
 * The rights are set by `chmod` once a directory or a file is created, so the `umask` of the process never
 * decides them. By default a directory is `2770` — the setgid bit makes all that is created below it belong
 * to the group of the root, whatever the process that creates it — and a stored file is `0440` : read-only,
 * even for its owner. Removing a file needs the right to write in its directory, not in the file.
 *
 * It is also a {@see StorageInventory} : it lists its keys by walking its two levels of directories, and measures
 * the disk its root lives on.
 *
 * @example
 * ```php
 * use oihana\files\storage\DiskStorage ;
 *
 * use function oihana\files\fileChecksum ;
 *
 * $storage = new DiskStorage( '/srv/library/storage' ) ;
 *
 * $key = fileChecksum( '/tmp/poster.webp' ) ;
 *
 * $storage->put( $key , '/tmp/poster.webp' ) ; // true : stored in /srv/library/storage/ab/cd/abcd…
 * $storage->put( $key , '/tmp/poster.webp' ) ; // false : already there, left as it is
 *
 * $stream = $storage->open( $key ) ;
 * ```
 *
 * @package oihana\files\storage
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
final class DiskStorage implements Storage , StorageInventory
{
    /**
     * Creates a storage under a root directory.
     *
     * @param string $root                 The root directory. It must exist : the storage creates what is below it, never the root.
     * @param int    $directoryPermissions The rights of a directory it creates.
     * @param int    $filePermissions      The rights of a file it stores.
     *
     * @throws DirectoryException When the root is not a directory, or cannot be read.
     */
    public function __construct
    (
        string                      $root ,
        public readonly int         $directoryPermissions = self::DEFAULT_DIRECTORY_PERMISSIONS ,
        public readonly int         $filePermissions      = self::DEFAULT_FILE_PERMISSIONS
    )
    {
        assertDirectory( $root ) ;
        $this->root = rtrim( $root , Char::SLASH ) ;
    }

    /**
     * The default rights of a directory the storage creates : read, write and cross for the owner and the
     * group, nothing for the others, and the setgid bit.
     */
    public const int DEFAULT_DIRECTORY_PERMISSIONS = 02770 ;

    /**
     * The default rights of a stored file : read for the owner and the group, nothing else.
     */
    public const int DEFAULT_FILE_PERMISSIONS = 0440 ;

    /**
     * The name of a file of the storage : a SHA-256 hash.
     */
    private const string KEY_PATTERN = '/^[0-9a-f]{64}$/' ;

    /**
     * The name of a directory of the storage : two characters of a hash.
     */
    private const string LEVEL_PATTERN = '/^[0-9a-f]{2}$/' ;

    /**
     * The root directory, without its trailing slash.
     */
    public readonly string $root ;

    /**
     * @inheritDoc
     */
    public function delete( string $key ) :bool
    {
        $file = $this->location( $key ) ;

        if ( !is_file( $file ) )
        {
            return false ;
        }

        if ( !@unlink( $file ) && is_file( $file ) )
        {
            throw new StorageException( sprintf( 'The content of the key "%s" cannot be removed.' , $key ) ) ;
        }

        return true ;
    }

    /**
     * The room left on the disk of the root, in bytes (`disk_free_space()`).
     *
     * @return int|null Null when the system cannot tell.
     */
    public function freeBytes() :?int
    {
        $bytes = @disk_free_space( $this->root ) ;

        return $bytes === false ? null : (int) $bytes ;
    }

    /**
     * @inheritDoc
     */
    public function has( string $key ) :bool
    {
        return is_file( $this->location( $key ) ) ;
    }

    /**
     * Every key under the root, in the order of the hashes.
     *
     * Walks `<root>/ab/cd/` and gives a name only when it is a SHA-256 hash filed where {@see hashPath()} puts it :
     * a hidden temporary file of a store in progress, or any file put there by hand, is not a key.
     *
     * @return iterable<string>
     *
     * @throws StorageException When a directory of the storage cannot be read.
     */
    public function keys() :iterable
    {
        foreach ( $this->entries( $this->root , self::LEVEL_PATTERN ) as $first )
        {
            $level = $this->root . Char::SLASH . $first ;

            foreach ( $this->entries( $level , self::LEVEL_PATTERN ) as $second )
            {
                $directory = $level . Char::SLASH . $second ;

                foreach ( $this->entries( $directory , self::KEY_PATTERN ) as $key )
                {
                    if ( str_starts_with( $key , $first . $second ) && is_file( $directory . Char::SLASH . $key ) )
                    {
                        yield $key ;
                    }
                }
            }
        }
    }

    /**
     * When the content of a key was stored : the modification time of its file.
     *
     * @param string $key The SHA-256 hash of the content.
     *
     * @return int|null A Unix timestamp, or null when the key holds nothing.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     */
    public function modified( string $key ) :?int
    {
        $file = $this->location( $key ) ;

        clearstatcache( true , $file ) ;

        $time = is_file( $file ) ? @filemtime( $file ) : false ;

        return $time === false ? null : $time ;
    }

    /**
     * @inheritDoc
     */
    public function open( string $key ) :mixed
    {
        $file = $this->location( $key ) ;

        $stream = is_file( $file ) ? @fopen( $file , 'rb' ) : false ;

        if ( $stream === false )
        {
            throw new StorageException( sprintf( 'The content of the key "%s" cannot be opened.' , $key ) ) ;
        }

        return $stream ;
    }

    /**
     * @inheritDoc
     */
    public function path( string $key ) :?string
    {
        $file = $this->location( $key ) ;

        return is_file( $file ) ? $file : null ;
    }

    /**
     * @inheritDoc
     */
    public function put( string $key , string $file ) :bool
    {
        $target = $this->location( $key ) ;

        if ( is_file( $target ) )
        {
            return false ;
        }

        if ( !is_file( $file ) || !is_readable( $file ) )
        {
            throw new StorageException( sprintf( 'The file "%s" cannot be read.' , $file ) ) ;
        }

        $directory = dirname( $target ) ;

        $this->makeDirectory( dirname( $directory ) ) ;
        $this->makeDirectory( $directory ) ;

        $temporary = $directory . Char::SLASH . Char::DOT . $key . Char::DOT . bin2hex( random_bytes( 6 ) ) ;

        try
        {
            if ( !@copy( $file , $temporary ) )
            {
                throw new StorageException( sprintf( 'The file "%s" cannot be copied into the storage.' , $file ) ) ;
            }

            if ( !@chmod( $temporary , $this->filePermissions ) )
            {
                throw new StorageException( sprintf( 'The rights of the content of the key "%s" cannot be set.' , $key ) ) ;
            }

            if ( @link( $temporary , $target ) )
            {
                return true ;
            }

            clearstatcache( true , $target ) ;

            if ( is_file( $target ) )
            {
                return false ;
            }

            throw new StorageException( sprintf( 'The content of the key "%s" cannot be stored.' , $key ) ) ;
        }
        finally
        {
            if ( is_file( $temporary ) )
            {
                @unlink( $temporary ) ;
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function size( string $key ) :int
    {
        $file = $this->location( $key ) ;

        clearstatcache( true , $file ) ;

        $size = is_file( $file ) ? @filesize( $file ) : false ;

        if ( $size === false )
        {
            throw new StorageException( sprintf( 'The key "%s" holds nothing.' , $key ) ) ;
        }

        return $size ;
    }

    /**
     * The size of the disk of the root, in bytes (`disk_total_space()`).
     *
     * @return int|null Null when the system cannot tell.
     */
    public function totalBytes() :?int
    {
        $bytes = @disk_total_space( $this->root ) ;

        return $bytes === false ? null : (int) $bytes ;
    }

    /**
     * The names of a directory of the storage that match a pattern, in order.
     *
     * @param string $directory The directory.
     * @param string $pattern   The pattern a name must match.
     *
     * @return list<string>
     *
     * @throws StorageException When the directory cannot be read.
     */
    private function entries( string $directory , string $pattern ) :array
    {
        $names = @scandir( $directory ) ;

        if ( $names === false )
        {
            throw new StorageException( sprintf( 'The directory "%s" cannot be read.' , $directory ) ) ;
        }

        $entries = [] ;

        foreach ( $names as $name )
        {
            if ( preg_match( $pattern , $name ) === 1 )
            {
                $entries[] = $name ;
            }
        }

        return $entries ;
    }

    /**
     * The absolute path of the content of a key.
     *
     * @throws InvalidArgumentException When the key is not a SHA-256 hash.
     */
    private function location( string $key ) :string
    {
        return $this->root . Char::SLASH . hashPath( $key ) ;
    }

    /**
     * Creates a directory of the storage, with its rights, when it does not exist yet.
     *
     * Two processes may create it at the same time : the one that loses finds it there, and goes on.
     *
     * @throws StorageException When the directory cannot be created.
     */
    private function makeDirectory( string $directory ) :void
    {
        if ( is_dir( $directory ) )
        {
            return ;
        }

        if ( !@mkdir( $directory ) )
        {
            clearstatcache( true , $directory ) ;

            if ( is_dir( $directory ) )
            {
                return ;
            }

            throw new StorageException( sprintf( 'The directory "%s" cannot be created.' , $directory ) ) ;
        }

        if ( !@chmod( $directory , $this->directoryPermissions ) )
        {
            throw new StorageException( sprintf( 'The rights of the directory "%s" cannot be set.' , $directory ) ) ;
        }
    }
}
