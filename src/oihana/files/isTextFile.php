<?php

namespace oihana\files ;

use oihana\enums\Char ;
use oihana\files\enums\MimeTypeAlias ;

/**
 * Tells whether the content of a file is text, whatever its format : a note, a CSV, a script, a page.
 *
 * `finfo` reads the encoding of the content, and says `binary` for what is not text. ASCII, UTF-8, UTF-16 with its
 * byte order mark and the older eight-bit encodings (Latin-1, Windows-1252) are text ; an image or an archive is not,
 * nor is an empty file, which has no encoding to read.
 *
 * It tells a text, not a plain text : a RTF, a SVG and some PDF are written in text too. The format is told by
 * {@see getMimeType()}. Only the start of the file is read — its first 64 KiB, measured on PHP 8.4 — : a
 * text followed by bytes further on is still told a text.
 *
 * The function never throws : it returns `false` when the path is not a file, or when the encoding cannot be read.
 *
 * @param string $file The path of the file to inspect.
 *
 * @return bool `true` when the content is text.
 *
 * @package oihana\files
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @example
 * ```php
 * use function oihana\files\isTextFile ;
 *
 * isTextFile( '/path/to/notes.md'  ) ; // true
 * isTextFile( '/path/to/logo.svg'  ) ; // true : an image, written in text
 * isTextFile( '/path/to/photo.jpg' ) ; // false
 * isTextFile( '/path/to/missing'   ) ; // false
 * ```
 */
function isTextFile( string $file ) :bool
{
    if ( !is_file( $file ) )
    {
        return false ;
    }

    $finfo = finfo_open( FILEINFO_MIME_ENCODING ) ;

    if ( $finfo === false )
    {
        // finfo_open does not fail when ext-fileinfo is available (a hard requirement).
        // @codeCoverageIgnoreStart
        return false ;
        // @codeCoverageIgnoreEnd
    }

    $encoding = finfo_file( $finfo , $file ) ;

    return !in_array( $encoding , [ false , Char::EMPTY , MimeTypeAlias::BINARY_ENCODING ] , true ) ;
}
