<?php

namespace oihana\files\tracks ;

/**
 * Reads a whole number written with its highest byte first, as the MP4 and the WebM write theirs.
 *
 * ```php
 * use function oihana\files\tracks\readBigEndian ;
 *
 * readBigEndian( "\x01\x00" ) ; // 256
 * readBigEndian( '' )         ; // 0
 * ```
 *
 * @param string $bytes The bytes, eight at most. A number of eight bytes too large for PHP comes out negative.
 *
 * @return int
 *
 * @package oihana\files\tracks
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function readBigEndian( string $bytes ) :int
{
    $number = 0 ;

    foreach ( str_split( $bytes ) as $byte )
    {
        $number = ( $number << 8 ) | ord( $byte ) ;
    }

    return $number ;
}
