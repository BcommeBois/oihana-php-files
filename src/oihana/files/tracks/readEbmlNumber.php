<?php

namespace oihana\files\tracks ;

/**
 * Reads the number a WebM writes before its content : the name of an element, or its length.
 *
 * Its first byte tells how many follow, by the place of its first bit set to one. This bit belongs to a name, and is taken
 * off a length. A length whose bits are all set to one is not known : a file written while it is recorded does not know
 * it yet.
 *
 * ```php
 * use function oihana\files\tracks\readEbmlNumber ;
 *
 * // The stream holds "\x82".
 * readEbmlNumber( $stream )                ; // 2, a length
 * readEbmlNumber( $stream , name : true )  ; // 0x82, a name
 * ```
 *
 * @param resource $stream The file, at the place of the number ; its position moves after it.
 * @param bool     $name   Whether the number is a name.
 *
 * @return int|null The number ; `-1` for a length that is not known ; `null` when there is none to read.
 *
 * @package oihana\files\tracks
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function readEbmlNumber( $stream , bool $name = false ) :?int
{
    $first = ord( (string) fread( $stream , 1 ) ) ;

    if ( $first === 0 ) // The end of the file, or a number of more than eight bytes.
    {
        return null ;
    }

    $more  = 7 - (int) log( $first , 2 ) ;
    $bytes = $more > 0 ? (string) fread( $stream , $more ) : '' ;

    if ( strlen( $bytes ) !== $more )
    {
        return null ;
    }

    $number = readBigEndian( chr( $first ) . $bytes ) ;

    if ( $name )
    {
        return $number ;
    }

    $mask = ( 1 << ( 7 * ( $more + 1 ) ) ) - 1 ;

    return ( $number & $mask ) === $mask ? -1 : $number & $mask ;
}
