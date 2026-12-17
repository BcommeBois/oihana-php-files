<?php

namespace oihana\files\images ;

use oihana\files\enums\ExifDirectory ;
use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;

/**
 * Reads the entries of an EXIF block, as an image carries it (`Imagick::getImageProfile( 'exif' )`).
 *
 * The block is read byte by byte — its main directory, then the directory of the photo and the one of the position it
 * points to —, in either byte order. Imagick also gives the EXIF values as properties, but loses some on the way : a
 * byte comes out as a dot (an altitude above or below the sea level reads the same), a character beyond ASCII too.
 *
 * Each value comes as its type asks : a text as a string, without its ending NUL ; a number as an int, a fraction as
 * a float (`null` when its denominator is zero) ; several numbers as a list ; bytes of no type as they are. An entry
 * pointing outside the block, or of a type it does not know, is left out : a damaged block gives what it can, never
 * an error.
 *
 * ```php
 * use function oihana\files\images\readExifProfile ;
 *
 * $exif = readExifProfile( $image->getImageProfile( 'exif' ) ) ;
 *
 * $exif[ 'main' ][ 0x010F ] ; // 'Fictive'            — the maker of the camera
 * $exif[ 'gps'  ][ 0x0002 ] ; // [ 43.0 , 36.0 , 16.92 ] — the latitude
 * ```
 *
 * @param string $profile The EXIF block, with or without its `Exif\0\0` header.
 *
 * @return array<string, array<int, int|float|string|null|list<int|float|null>>> The entries of each directory read,
 *                                                                                  by {@see ExifDirectory}, then by tag.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function readExifProfile( string $profile ) :array
{
    $start = strpos( $profile , "Exif\0\0" ) ;
    $tiff  = $start === false ? $profile : substr( $profile , $start + 6 ) ;

    $order = substr( $tiff , 0 , 2 ) ;

    if ( $order !== 'II' && $order !== 'MM' )
    {
        return [] ;
    }

    $little = $order === 'II' ;
    $length = strlen( $tiff ) ;

    $u16 = static function( int $at ) use ( $tiff , $little , $length ) :?int
    {
        if ( $at < 0 || $at + 2 > $length )
        {
            return null ;
        }

        $value = unpack( $little ? 'v' : 'n' , $tiff , $at ) ;

        return is_array( $value ) && is_int( $value[ 1 ] ) ? $value[ 1 ] : null ;
    } ;

    $u32 = static function( int $at ) use ( $tiff , $little , $length ) :?int
    {
        if ( $at < 0 || $at + 4 > $length )
        {
            return null ;
        }

        $value = unpack( $little ? 'V' : 'N' , $tiff , $at ) ;

        return is_array( $value ) && is_int( $value[ 1 ] ) ? $value[ 1 ] : null ;
    } ;

    $signed = static fn( int $value ) :int => $value >= 0x80000000 ? $value - 0x100000000 : $value ;

    $readDirectory = static function( int $offset ) use ( $tiff , $length , $u16 , $u32 , $signed ) :array
    {
        $entries = [] ;
        $count   = $u16( $offset ) ;

        if ( $count === null )
        {
            return $entries ;
        }

        for ( $index = 0 ; $index < $count ; $index++ )
        {
            $at    = $offset + 2 + 12 * $index ;
            $tag   = $u16( $at ) ;
            $type  = $u16( $at + 2 ) ;
            $items = $u32( $at + 4 ) ;

            if ( $tag === null || $type === null || $items === null || !isset( ExifType::SIZES[ $type ] ) )
            {
                continue ;
            }

            $size = ExifType::SIZES[ $type ] * $items ;
            $from = $size <= 4 ? $at + 8 : $u32( $at + 8 ) ;

            if ( $from === null || $from + $size > $length )
            {
                continue ;
            }

            $values = [] ;

            for ( $item = 0 ; $item < $items && $type !== ExifType::ASCII && $type !== ExifType::UNDEFINED ; $item++ )
            {
                $place = $from + ExifType::SIZES[ $type ] * $item ;

                $values[] = match( $type )
                {
                    ExifType::BYTE      => ord( $tiff[ $place ] ) ,
                    ExifType::SHORT     => $u16( $place ) ,
                    ExifType::LONG      => $u32( $place ) ,
                    ExifType::SLONG     => $signed( (int) $u32( $place ) ) ,
                    ExifType::RATIONAL  => ( $denominator = (int) $u32( $place + 4 ) ) === 0 ? null : (float) $u32( $place ) / $denominator ,
                    default             => ( $denominator = $signed( (int) $u32( $place + 4 ) ) ) === 0 ? null : (float) $signed( (int) $u32( $place ) ) / $denominator ,
                } ;
            }

            $entries[ $tag ] = match( $type )
            {
                ExifType::ASCII     => rtrim( substr( $tiff , $from , $size ) , "\0" ) ,
                ExifType::UNDEFINED => substr( $tiff , $from , $size ) ,
                default             => count( $values ) === 1 ? $values[ 0 ] : $values ,
            } ;
        }

        return $entries ;
    } ;

    $main = $u32( 4 ) ;

    if ( $main === null )
    {
        return [] ;
    }

    $directories = [ ExifDirectory::MAIN => $readDirectory( $main ) ] ;

    foreach ( [ ExifDirectory::EXIF => ExifTag::EXIF_DIRECTORY , ExifDirectory::GPS => ExifTag::GPS_DIRECTORY ] as $name => $pointer )
    {
        $offset = $directories[ ExifDirectory::MAIN ][ $pointer ] ?? null ;

        if ( is_int( $offset ) && $offset > 0 && $offset < $length )
        {
            $directories[ $name ] = $readDirectory( $offset ) ;
        }
    }

    return $directories ;
}
