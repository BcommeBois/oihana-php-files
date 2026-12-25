<?php

namespace oihana\files ;

/**
 * Tells whether a file is a WebVTT, the text track a browser shows over a video : its subtitles.
 *
 * It has three things a player needs : it starts with the word `WEBVTT`, after a byte order mark or not ; it is written in
 * UTF-8, the only encoding of the format ; it holds one text at least, with the time it is shown (`00:01.000 --> 00:04.000`).
 * The name of the file does not count.
 *
 * It is not a validator : a block in error among others is left to the player, which skips it. A SubRip (`.srt`) is not a
 * WebVTT : it has no first word, and writes its times with a comma.
 *
 * A file that does not start as a WebVTT is told after its first bytes. One that does is read whole, in memory : a caller
 * who does not trust its size checks it first.
 *
 * The function never throws : it returns `false` when the path is not a file, or when the file cannot be read.
 *
 * @param string $file The path of the file to inspect.
 *
 * @return bool `true` when the file is a WebVTT.
 *
 * @package oihana\files
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @see https://www.w3.org/TR/webvtt1/
 *
 * @example
 * ```php
 * use function oihana\files\isWebVttFile ;
 *
 * isWebVttFile( '/path/to/film.fr.vtt' ) ; // true
 * isWebVttFile( '/path/to/film.fr.srt' ) ; // false
 * isWebVttFile( '/path/to/film.mp4'    ) ; // false
 * isWebVttFile( '/path/to/missing'     ) ; // false
 * ```
 */
function isWebVttFile( string $file ) :bool
{
    if ( !is_file( $file ) )
    {
        return false ;
    }

    // The byte order mark, the word and the character that ends it : 10 bytes.
    $start = @file_get_contents( $file , length : 10 ) ;

    if ( $start === false || preg_match( '/^(?:\xEF\xBB\xBF)?WEBVTT(?:[ \t\r\n]|$)/D' , $start ) !== 1 )
    {
        return false ;
    }

    $content = @file_get_contents( $file ) ;

    if ( $content === false || !mb_check_encoding( $content , 'UTF-8' ) )
    {
        return false ;
    }

    // A line may end with CR, LF or both. The hours are optional.
    return preg_match( '/(*ANYCRLF)^(?:\d{2,}:)?[0-5]\d:[0-5]\d\.\d{3}[ \t]*-->[ \t]*(?:\d{2,}:)?[0-5]\d:[0-5]\d\.\d{3}(?:[ \t]|$)/m' , $content ) === 1 ;
}
