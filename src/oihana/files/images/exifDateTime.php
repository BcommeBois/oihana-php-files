<?php

namespace oihana\files\images ;

use DateTimeImmutable ;

/**
 * Turns an EXIF date — `2026:05:14 10:32:07` — into ISO 8601, with its offset when the camera wrote it.
 *
 * A date that is not a real one (`0000:00:00 00:00:00`, a 31st of February, a text) gives `null` ; an offset that is
 * not `±HH:MM` is left out.
 *
 * ```php
 * use function oihana\files\images\exifDateTime ;
 *
 * exifDateTime( '2026:05:14 10:32:07' , '+02:00' ) ; // '2026-05-14T10:32:07+02:00'
 * exifDateTime( '2026:05:14 10:32:07' ) ;            // '2026-05-14T10:32:07'
 * ```
 *
 * @param mixed $date   The date, as the EXIF writes it.
 * @param mixed $offset Its offset from UTC, `+02:00`.
 *
 * @return string|null The date in ISO 8601, or `null`.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function exifDateTime( mixed $date , mixed $offset = null ) :?string
{
    $format = 'Y:m:d H:i:s' ;

    if ( !is_string( $date ) )
    {
        return null ;
    }

    $date = trim( $date ) ;
    $read = DateTimeImmutable::createFromFormat( '!' . $format , $date ) ;

    if ( $read === false || $read->format( $format ) !== $date )
    {
        return null ;
    }

    $iso = $read->format( 'Y-m-d\TH:i:s' ) ;

    return is_string( $offset ) && preg_match( '/^[+-](?:[01]\d|2[0-3]):[0-5]\d$/' , $offset ) === 1 ? $iso . $offset : $iso ;
}
