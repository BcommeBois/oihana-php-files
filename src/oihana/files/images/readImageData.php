<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;

use oihana\files\enums\CompassPoint ;
use oihana\files\enums\ExifDirectory ;
use oihana\files\enums\ExifTag ;
use oihana\files\enums\ImageProfile ;
use oihana\files\enums\IptcTag ;

/**
 * Reads what a photo tells of itself : where and when it was taken, with what camera, by whom, and what it shows.
 *
 * The data come from the EXIF block ({@see readExifProfile()}) and the IPTC block (`iptcparse()`) of the image. An
 * image only pinged (`Imagick::pingImage()`) carries them : the pixels need not be decoded.
 *
 * - **the position** — latitude, longitude, altitude — comes whole or not at all : a latitude beyond 90°, a longitude
 *   beyond 180°, or one without the other, gives no position ;
 * - **the date of the shot** comes in ISO 8601, with its offset when the camera wrote it ({@see exifDateTime()}) ;
 * - **the author, the copyright and the caption** are taken from the IPTC first, then from the EXIF : the EXIF writes
 *   them in ASCII, the IPTC keeps the accents ;
 * - **the keywords** come from the IPTC only.
 *
 * A text is trimmed, an empty one is `null` ; a text that is not UTF-8 is read as Latin-1, the encoding of older
 * cameras and software. Nothing in the image is changed.
 *
 * ```php
 * use function oihana\files\images\readImageData ;
 *
 * $image = new Imagick() ;
 * $image->pingImage( '/var/uploads/photo.jpg' ) ;
 *
 * $data = readImageData( $image ) ;
 *
 * $data->hasLocation() ; // true
 * $data->latitude ;      // 43.6047
 * $data->dateCreated ;   // '2026-05-14T10:32:07+02:00'
 * $data->make ;          // 'Fictive'
 * ```
 *
 * @param Imagick $image The image, read or only pinged.
 *
 * @return ImageData What the photo tells ; every value `null` when it tells nothing.
 *
 * @throws ImagickException If Imagick cannot give the blocks of the image.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function readImageData( Imagick $image ) :ImageData
{
    $profiles = $image->getImageProfiles( '*' , false ) ;

    $exif = in_array( ImageProfile::EXIF , $profiles , true ) ? readExifProfile( $image->getImageProfile( ImageProfile::EXIF ) ) : [] ;
    $iptc = in_array( ImageProfile::IPTC , $profiles , true ) ? iptcparse( $image->getImageProfile( ImageProfile::IPTC ) ) : false ;
    $iptc = is_array( $iptc ) ? $iptc : [] ;

    $main  = $exif[ ExifDirectory::MAIN ] ?? [] ;
    $photo = $exif[ ExifDirectory::EXIF ] ?? [] ;
    $gps   = $exif[ ExifDirectory::GPS  ] ?? [] ;

    $text = static function( mixed $value ) :?string
    {
        if ( !is_string( $value ) )
        {
            return null ;
        }

        if ( preg_match( '//u' , $value ) !== 1 )
        {
            $value = preg_replace_callback( '/[\x80-\xFF]/' , static fn( array $byte ) :string => chr( 0xC0 | ord( $byte[ 0 ] ) >> 6 ) . chr( 0x80 | ord( $byte[ 0 ] ) & 0x3F ) , $value ) ?? '' ;
        }

        $value = trim( str_replace( "\0" , '' , $value ) ) ;

        return $value === '' ? null : $value ;
    } ;

    $first = static fn( string $tag ) :mixed => is_array( $iptc[ $tag ] ?? null ) ? ( $iptc[ $tag ][ 0 ] ?? null ) : null ;

    $latitude  = exifDegrees( $gps[ ExifTag::GPS_LATITUDE  ] ?? null , $gps[ ExifTag::GPS_LATITUDE_REF  ] ?? null ) ;
    $longitude = exifDegrees( $gps[ ExifTag::GPS_LONGITUDE ] ?? null , $gps[ ExifTag::GPS_LONGITUDE_REF ] ?? null ) ;

    if ( $latitude === null || $longitude === null || abs( $latitude ) > 90 || abs( $longitude ) > 180 )
    {
        $latitude = $longitude = null ;
    }

    $altitude = $gps[ ExifTag::GPS_ALTITUDE ] ?? null ;
    $altitude = $latitude !== null && is_float( $altitude ) ? ( ( $gps[ ExifTag::GPS_ALTITUDE_REF ] ?? 0 ) === 1 ? -$altitude : $altitude ) : null ;

    $keywords = [] ;

    foreach ( (array) ( $iptc[ IptcTag::KEYWORDS ] ?? [] ) as $keyword )
    {
        $keyword = $text( $keyword ) ;

        if ( $keyword !== null && !in_array( $keyword , $keywords , true ) )
        {
            $keywords[] = $keyword ;
        }
    }

    $orientation = $main[ ExifTag::ORIENTATION ] ?? null ;

    return new ImageData
    (
        latitude    : $latitude ,
        longitude   : $longitude ,
        altitude    : $altitude ,
        dateCreated : exifDateTime( $photo[ ExifTag::DATE_TIME_ORIGINAL ] ?? null , $photo[ ExifTag::OFFSET_TIME_ORIGINAL ] ?? null ) ,
        make        : $text( $main[ ExifTag::MAKE  ] ?? null ) ,
        model       : $text( $main[ ExifTag::MODEL ] ?? null ) ,
        author      : $text( $first( IptcTag::BY_LINE          ) ) ?? $text( $main[ ExifTag::ARTIST            ] ?? null ) ,
        copyright   : $text( $first( IptcTag::COPYRIGHT_NOTICE ) ) ?? $text( $main[ ExifTag::COPYRIGHT         ] ?? null ) ,
        caption     : $text( $first( IptcTag::CAPTION          ) ) ?? $text( $main[ ExifTag::IMAGE_DESCRIPTION ] ?? null ) ,
        keywords    : $keywords ,
        orientation : is_int( $orientation ) && $orientation >= 1 && $orientation <= 8 ? $orientation : null ,
    ) ;
}
