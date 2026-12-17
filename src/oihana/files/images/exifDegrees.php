<?php

namespace oihana\files\images ;

use oihana\files\enums\CompassPoint ;

/**
 * Turns an EXIF coordinate — degrees, minutes, seconds, and its side — into decimal degrees.
 *
 * The south and the west are negative. A coordinate that is not three readable numbers, or whose side is not one of
 * `N`, `S`, `E`, `W` ({@see CompassPoint}), gives `null`.
 *
 * ```php
 * use function oihana\files\images\exifDegrees ;
 *
 * exifDegrees( [ 43.0 , 36.0 , 16.92 ] , 'N' ) ; // 43.6047
 * exifDegrees( [ 1.0 , 26.0 , 39.12 ] , 'W' ) ;  // -1.4442
 * ```
 *
 * @param mixed $value The coordinate, as {@see readExifProfile()} reads it : three numbers.
 * @param mixed $side  Its side : `N`, `S`, `E` or `W`.
 *
 * @return float|null The decimal degrees, or `null`.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function exifDegrees( mixed $value , mixed $side ) :?float
{
    if ( !is_array( $value ) || count( $value ) !== 3 || !in_array( $side , [ CompassPoint::NORTH , CompassPoint::SOUTH , CompassPoint::EAST , CompassPoint::WEST ] , true ) )
    {
        return null ;
    }

    [ $degrees , $minutes , $seconds ] = array_values( $value ) ;

    if ( !is_numeric( $degrees ) || !is_numeric( $minutes ) || !is_numeric( $seconds ) )
    {
        return null ;
    }

    $decimal = (float) $degrees + (float) $minutes / 60 + (float) $seconds / 3600 ;

    return $side === CompassPoint::SOUTH || $side === CompassPoint::WEST ? -$decimal : $decimal ;
}
