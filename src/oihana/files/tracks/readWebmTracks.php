<?php

namespace oihana\files\tracks ;

use oihana\files\enums\TrackType ;

/**
 * Reads what the tracks of a WebM hold, in their order — or `null` when they cannot be read.
 *
 * A WebM is a list of elements, each with its name and its length. The element `Tracks` describes the tracks, before the
 * content : what comes before it is stepped over. A Matroska (MKV) is written the same way.
 *
 * A file that is cut before its tracks, or whose lengths are false, gives `null` : nothing is guessed. The walk stops after
 * 4,096 elements, whatever the file says.
 *
 * ```php
 * use function oihana\files\tracks\readWebmTracks ;
 *
 * readWebmTracks( fopen( '/path/to/film.webm' , 'rb' ) ) ; // [ 'video' , 'audio' ]
 * readWebmTracks( fopen( '/path/to/note.webm' , 'rb' ) ) ; // [ 'audio' ]
 * ```
 *
 * @param resource $stream The file, opened for reading ; its position is moved.
 *
 * @return list<string>|null The tracks, among {@see TrackType} ; `null` when the file does not tell them.
 *
 * @package oihana\files\tracks
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function readWebmTracks( $stream ) :?array
{
    // The names of the elements, as the format writes them.
    $head    = 0x1A45DFA3 ;
    $segment = 0x18538067 ;
    $list    = 0x1654AE6B ;
    $entry   = 0xAE       ;
    $type    = 0x83       ;

    $end    = fstat( $stream )[ 'size' ] ?? 0 ;
    $inside = false ;
    $tracks = [] ;

    rewind( $stream ) ;

    for ( $elements = 0 ; ( $position = (int) ftell( $stream ) ) < $end ; $elements++ )
    {
        $name   = readEbmlNumber( $stream , name : true ) ;
        $length = readEbmlNumber( $stream ) ;

        if ( $elements === 4096 || $name === null || $length === null || ( $position === 0 && $name !== $head ) )
        {
            return null ;
        }

        if ( $name === $segment && !$inside ) // The whole content : its length may not be known.
        {
            continue ;
        }

        $start = (int) ftell( $stream ) ;

        if ( $length < 0 || $length > $end - $start )
        {
            return null ;
        }

        if ( $name === $list && !$inside )
        {
            $inside = true ;
            $end    = $start + $length ;

            continue ;
        }

        if ( $inside && $name === $entry )
        {
            continue ;
        }

        if ( $inside && $name === $type )
        {
            $tracks[] = match ( $length > 0 && $length <= 8 ? readBigEndian( (string) fread( $stream , $length ) ) : 0 )
            {
                1 , 3   => TrackType::VIDEO , // 3 : pictures and sound in the same track.
                2       => TrackType::AUDIO ,
                default => TrackType::OTHER ,
            } ;
        }

        fseek( $stream , $start + $length ) ;
    }

    return $inside ? $tracks : null ;
}
