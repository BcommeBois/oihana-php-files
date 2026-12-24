<?php

namespace oihana\files\tracks ;

use oihana\files\enums\TrackType ;

/**
 * Reads what the tracks of an MP4 hold, in their order — or `null` when they cannot be read.
 *
 * An MP4 is a list of boxes, each with its length and its name. The box `moov` describes the tracks, at the start of the
 * file or at its end : the boxes before it are stepped over, never read, so that a film of several gigabytes costs as
 * little as a note. The picture of a sound — the cover of an album — is not a track. An M4A, an M4V and a MOV are written
 * the same way.
 *
 * A file that is cut, or whose lengths are false, gives `null` : nothing is guessed. The walk stops after 4,096 boxes,
 * whatever the file says.
 *
 * ```php
 * use function oihana\files\tracks\readMp4Tracks ;
 *
 * readMp4Tracks( fopen( '/path/to/film.mp4' , 'rb' ) ) ; // [ 'video' , 'audio' ]
 * readMp4Tracks( fopen( '/path/to/note.m4a' , 'rb' ) ) ; // [ 'audio' ]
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
function readMp4Tracks( $stream ) :?array
{
    $end      = fstat( $stream )[ 'size' ] ?? 0 ;
    $inside   = false ;
    $position = 0 ;
    $tracks   = [] ;

    for ( $boxes = 0 ; $end - $position >= 8 ; $boxes++ )
    {
        if ( $boxes === 4096 || fseek( $stream , $position ) !== 0 )
        {
            return null ;
        }

        $bytes  = (string) fread( $stream , 16 ) ;
        $length = readBigEndian( substr( $bytes , 0 , 4 ) ) ;
        $name   = substr( $bytes , 4 , 4 ) ;
        $header = 8 ;

        if ( $length === 1 ) // The length does not fit in four bytes : eight follow the name.
        {
            $length = readBigEndian( substr( $bytes , 8 , 8 ) ) ;
            $header = 16 ;
        }
        elseif ( $length === 0 ) // The box goes to the end.
        {
            $length = $end - $position ;
        }

        if ( $length < $header || $length > $end - $position )
        {
            return null ;
        }

        if ( !$inside && $name === 'moov' )
        {
            $inside    = true ;
            $end       = $position + $length ;
            $position += $header ;

            continue ;
        }

        if ( $inside && ( $name === 'trak' || $name === 'mdia' ) )
        {
            $position += $header ;

            continue ;
        }

        if ( $inside && $name === 'hdlr' )
        {
            fseek( $stream , $position + $header + 8 ) ;

            $tracks[] = match ( fread( $stream , 4 ) )
            {
                'soun'                   => TrackType::AUDIO ,
                'auxv' , 'pict' , 'vide' => TrackType::VIDEO ,
                default                  => TrackType::OTHER ,
            } ;
        }

        $position += $length ;
    }

    return $inside ? $tracks : null ;
}
