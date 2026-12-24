<?php

namespace oihana\files ;

use oihana\files\enums\FileMimeType ;
use oihana\files\enums\TrackType ;

use function oihana\files\tracks\readMp4Tracks ;
use function oihana\files\tracks\readWebmTracks ;

/**
 * Returns the type of sound of an MP4 or of a WebM that holds no picture — `null` for any other file.
 *
 * Both are containers : the same format holds a film, or a voice alone. `finfo` reads the start of the file only, and says
 * `video/mp4` or `video/webm` for a voice recorded by a browser. This function reads the tracks : at least one of sound,
 * and none of pictures, is a sound.
 *
 * It answers `null` for a film, for a file whose tracks cannot be read — cut, or damaged —, and for a file `finfo`
 * already says to be a sound, an MP3 or an M4A : {@see getMimeType()} is then right.
 *
 * The function never throws. Only the description of the tracks is read, whatever the size of the file.
 *
 * ```php
 * use function oihana\files\getSoundMimeType ;
 *
 * getSoundMimeType( '/path/to/note.mp4'  ) ; // 'audio/mp4'  : a voice, that finfo says video/mp4
 * getSoundMimeType( '/path/to/note.webm' ) ; // 'audio/webm' : a voice, that finfo says video/webm
 * getSoundMimeType( '/path/to/film.mp4'  ) ; // null
 * getSoundMimeType( '/path/to/song.mp3'  ) ; // null : finfo says audio/mpeg
 * ```
 *
 * @param string $file The path of the file to inspect.
 *
 * @return string|null `audio/mp4`, `audio/webm`, or `null`.
 *
 * @package oihana\files
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function getSoundMimeType( string $file ) :?string
{
    $mimeType = getMimeType( $file ) ;

    if ( $mimeType !== FileMimeType::MP4 && $mimeType !== FileMimeType::WEBM )
    {
        return null ;
    }

    $stream = @fopen( $file , 'rb' ) ;

    if ( $stream === false )
    {
        // getMimeType() has just read the file.
        // @codeCoverageIgnoreStart
        return null ;
        // @codeCoverageIgnoreEnd
    }

    $webm   = $mimeType === FileMimeType::WEBM ;
    $tracks = ( $webm ? readWebmTracks( $stream ) : readMp4Tracks( $stream ) ) ?? [] ;

    fclose( $stream ) ;

    if ( !in_array( TrackType::AUDIO , $tracks , true ) || in_array( TrackType::VIDEO , $tracks , true ) )
    {
        return null ;
    }

    return $webm ? FileMimeType::WEBM_AUDIO : FileMimeType::M4A[ 0 ] ;
}
