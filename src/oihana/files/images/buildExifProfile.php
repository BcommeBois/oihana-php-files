<?php

namespace oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;

/**
 * Writes an EXIF block : a main directory, and the directories of the photo and of the position when they are given.
 *
 * The block is the one {@see readExifProfile()} reads back : its `Exif\0\0` header, then the TIFF bytes, in the
 * big-endian (`MM`) or the little-endian (`II`) order. The places of the directories of the photo and of the position
 * are written by the function : the main directory must not give them. The entries of each directory are written in
 * the order of their numbers, as the TIFF asks.
 *
 * PHP reads an EXIF block (`exif_read_data()`), but writes none : this one is ready for
 * `Imagick::profileImage( 'exif' , $block )`, or for the APP1 segment of a JPEG — 65 533 bytes at most.
 *
 * ```php
 * use oihana\files\enums\ExifTag ;
 * use oihana\files\images\ExifEntry ;
 *
 * use function oihana\files\images\buildExifProfile ;
 *
 * $block = buildExifProfile
 * (
 *     main  : [ ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ] ,
 *     photo : [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ] ,
 *     gps   :
 *     [
 *         ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) ,
 *         ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] ) ,
 *     ]
 * ) ;
 * ```
 *
 * @param list<ExifEntry> $main         The entries of the main directory : the camera, the orientation, the author.
 * @param list<ExifEntry> $photo        The entries of the directory of the photo : the date of the shot.
 * @param list<ExifEntry> $gps          The entries of the directory of the position.
 * @param bool            $littleEndian Writes the block in the little-endian order (`II`) ; big-endian (`MM`) by default.
 *
 * @return string The EXIF block, with its `Exif\0\0` header.
 *
 * @throws InvalidArgumentException When a directory gives a number twice, the main one gives the place of another,
 *                                  or the block passes 65 533 bytes.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function buildExifProfile( array $main , array $photo = [] , array $gps = [] , bool $littleEndian = false ) :string
{
    $header  = "Exif\0\0" ;
    $largest = 65533 ;

    $u16 = static fn( int $value ) :string => pack( $littleEndian ? 'v' : 'n' , $value ) ;
    $u32 = static fn( int $value ) :string => pack( $littleEndian ? 'V' : 'N' , $value ) ;

    foreach ( [ $main , $photo , $gps ] as $entries )
    {
        $tags = array_map( static fn( ExifEntry $entry ) :int => $entry->tag , $entries ) ;

        if ( count( $tags ) !== count( array_unique( $tags ) ) )
        {
            throw new InvalidArgumentException( 'An EXIF directory gives the same number twice.' ) ;
        }
    }

    foreach ( $main as $entry )
    {
        if ( $entry->tag === ExifTag::EXIF_DIRECTORY || $entry->tag === ExifTag::GPS_DIRECTORY )
        {
            throw new InvalidArgumentException( 'The places of the directories of the photo and of the position are written by buildExifProfile(), not given.' ) ;
        }
    }

    $size = static function( ExifEntry ...$entries ) use ( $littleEndian ) :int
    {
        $total = 2 + 12 * count( $entries ) + 4 ;

        foreach ( $entries as $entry )
        {
            $length = strlen( $entry->bytes( $littleEndian ) ) ;
            $total += $length > 4 ? $length + $length % 2 : 0 ;
        }

        return $total ;
    } ;

    $directory = static function( int $offset , ExifEntry ...$entries ) use ( $littleEndian , $u16 , $u32 ) :string
    {
        usort( $entries , static fn( ExifEntry $a , ExifEntry $b ) :int => $a->tag <=> $b->tag ) ;

        $place = $offset + 2 + 12 * count( $entries ) + 4 ;
        $table = $u16( count( $entries ) ) ;
        $data  = '' ;

        foreach ( $entries as $entry )
        {
            $bytes  = $entry->bytes( $littleEndian ) ;
            $table .= $u16( $entry->tag ) . $u16( $entry->type ) . $u32( $entry->count() ) ;

            if ( strlen( $bytes ) <= 4 )
            {
                $table .= str_pad( $bytes , 4 , "\0" ) ;
            }
            else
            {
                $table .= $u32( $place + strlen( $data ) ) ;
                $data  .= $bytes . ( strlen( $bytes ) % 2 === 1 ? "\0" : '' ) ;
            }
        }

        return $table . $u32( 0 ) . $data ;
    } ;

    $pointers = array_filter( [ ExifTag::EXIF_DIRECTORY => $photo , ExifTag::GPS_DIRECTORY => $gps ] , static fn( array $entries ) :bool => $entries !== [] ) ;

    $placeholders = array_map( static fn( int $tag ) :ExifEntry => new ExifEntry( $tag , ExifType::LONG , [ 0 ] ) , array_keys( $pointers ) ) ;

    $offset = 8 + $size( ...$main , ...$placeholders ) ;
    $tables = '' ;

    foreach ( $pointers as $tag => $entries )
    {
        $main[]  = new ExifEntry( $tag , ExifType::LONG , [ $offset ] ) ;
        $tables .= $directory( $offset , ...$entries ) ;
        $offset += $size( ...$entries ) ;
    }

    $block = $header . ( $littleEndian ? 'II' : 'MM' ) . $u16( 42 ) . $u32( 8 ) . $directory( 8 , ...$main ) . $tables ;

    if ( strlen( $block ) > $largest )
    {
        throw new InvalidArgumentException( sprintf( 'The EXIF block takes %d bytes, more than the %d of a JPEG segment.' , strlen( $block ) , $largest ) ) ;
    }

    return $block ;
}
