<?php

namespace oihana\files\storage ;

use InvalidArgumentException ;

use oihana\enums\Char ;

/**
 * Returns the relative path where a file is stored by its SHA-256 hash.
 *
 * The first two pairs of characters of the hash become two levels of directories, so that no directory
 * ever holds more than 65 536 entries at one level : `ab/cd/abcd…`. The file name is the hash itself,
 * without any extension : nothing of the name a client gave reaches the disk, and a stored file is never
 * executed nor served according to an extension.
 *
 * @param string $hash The SHA-256 hash of the file : 64 lowercase hexadecimal characters.
 *
 * @return string The relative path, without a leading slash.
 *
 * @throws InvalidArgumentException When the hash is not 64 lowercase hexadecimal characters.
 *
 * @example
 * ```php
 * use function oihana\files\storage\hashPath ;
 *
 * echo hashPath( hash( 'sha256' , 'spring fair' ) ) ;
 * // 'b5/0d/b50d…' (the hash, filed under its first two pairs of characters)
 * ```
 *
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 * @package oihana\files\storage
 */
function hashPath( string $hash ) :string
{
    if ( preg_match( '/^[0-9a-f]{64}$/' , $hash ) !== 1 )
    {
        throw new InvalidArgumentException
        (
            sprintf( 'The hash "%s" is not a SHA-256 hash : 64 lowercase hexadecimal characters expected.' , $hash )
        ) ;
    }

    return substr( $hash , 0 , 2 ) . Char::SLASH . substr( $hash , 2 , 2 ) . Char::SLASH . $hash ;
}
