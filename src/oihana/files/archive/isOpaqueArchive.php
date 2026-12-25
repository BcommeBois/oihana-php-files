<?php

namespace oihana\files\archive ;

use ZipArchive ;

use oihana\enums\Char ;

/**
 * Tells whether a file is an archive, or holds one, that another program may skip without a word.
 *
 * An antivirus calls clean an archive it cannot unfold: ClamAV says nothing of a zip compressed by a method it does not
 * know. The recent Office and OpenDocument files are zip archives too. The answer is `true` for:
 *
 * - a zip that compresses a file otherwise than all the tools do: by LZMA, PPMd, Deflate64…;
 * - a zip that cannot be opened, or whose two lists of files do not agree: two programs would not read the same;
 * - a zip with a password on one of its files, or with a file that cannot be read;
 * - a RAR, that many programs read with an added module only, or a 7z, that has as many methods as a zip;
 * - a zip that holds one of these, at any depth, and one that is too deep or too large to be looked into.
 *
 * An archive is known by its first bytes, never by its name. Any other file is not opaque: `false`. The checksums are
 * not verified: a file whose checksum is wrong is still looked into.
 *
 * The function never throws. In doubt, it returns `true`; a path that is not a file gives `false`.
 *
 * @param string $file       The path of the file. It is not changed.
 * @param int    $maxLevels  How many archives may hold one another, the file included. A chart of a Word document holds
 *                           a book: two levels.
 * @param int    $maxEntries The most files looked at, all the archives together.
 * @param int    $maxBytes   The most bytes the archives it holds take once unfolded, all together. They are written in
 *                           the temporary directory of the system, then removed.
 *
 * @return bool `true` when a part of the file may be left unread.
 *
 * @package oihana\files\archive
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @example
 * ```php
 * use function oihana\files\archive\isOpaqueArchive ;
 *
 * isOpaqueArchive( '/path/to/plans.zip'  ) ; // false : made by a usual tool
 * isOpaqueArchive( '/path/to/lzma.zip'   ) ; // true
 * isOpaqueArchive( '/path/to/report.pdf' ) ; // false : not an archive
 * ```
 */
function isOpaqueArchive( string $file , int $maxLevels = 5 , int $maxEntries = 10_000 , int $maxBytes = 100 * 1024 ** 2 ) :bool
{
    $closed = '/^(?:Rar!\x1A\x07|7z\xBC\xAF\x27\x1C)/' ;           // The first bytes of a RAR, of a 7z.
    $zipped = '/^PK(?:\x03\x04|\x05\x06|\x07\x08|00PK\x03\x04)/' ; // Of a zip: with files, empty, cut in parts.

    $head = is_file( $file ) ? (string) @file_get_contents( $file , length : 8 ) : Char::EMPTY ;

    if ( preg_match( $closed , $head ) === 1 )
    {
        return true ;
    }

    if ( preg_match( $zipped , $head ) !== 1 )
    {
        return false ;
    }

    $copies = [] ;
    $queue  = [ [ $file , 1 ] ] ;

    try
    {
        while ( ( $next = array_shift( $queue ) ) !== null )
        {
            [ $path , $level ] = $next ;

            $zip = new ZipArchive() ;

            // Strictly: the list at the end of the archive says what the head of each file says.

            if ( $zip->open( $path , ZipArchive::RDONLY | ZipArchive::CHECKCONS ) !== true )
            {
                return true ;
            }

            $maxEntries -= $zip->numFiles ;

            if ( $maxEntries < 0 )
            {
                return true ;
            }

            for ( $i = 0 ; $i < $zip->numFiles ; $i++ )
            {
                $entry = $zip->statIndex( $i ) ;

                if ( $entry === false || !in_array( $entry[ 'comp_method' ] , [ ZipArchive::CM_STORE , ZipArchive::CM_DEFLATE ] , true ) )
                {
                    return true ;
                }

                $size = $entry[ 'size' ] ;

                // An empty file takes five bytes at most once compressed: one that takes more is not empty.

                if ( $size === 0 )
                {
                    if ( $entry[ 'comp_size' ] > 5 )
                    {
                        return true ;
                    }

                    continue ;
                }

                $stream = @$zip->getStreamIndex( $i ) ;
                $head   = $stream === false ? Char::EMPTY : (string) @fread( $stream , 8 ) ;

                if ( $stream === false || $head === Char::EMPTY || preg_match( $closed , $head ) === 1 )
                {
                    return true ;
                }

                if ( preg_match( $zipped , $head ) !== 1 )
                {
                    continue ;
                }

                // An archive in the archive: it is copied, to be opened in its turn.

                $maxBytes -= $size ;
                $copy      = $level < $maxLevels && $maxBytes >= 0 ? tempnam( sys_get_temp_dir() , 'opaque_archive_' ) : false ;

                if ( $copy === false )
                {
                    return true ;
                }

                $copies[] = $copy ;
                $target   = @fopen( $copy , 'wb' ) ;
                $rest     = $size - strlen( $head ) ;

                // No more than what the archive says is read, however far it unfolds.

                $copied = $target !== false
                       && @fwrite( $target , $head ) === strlen( $head )
                       && ( $rest <= 0 || @stream_copy_to_stream( $stream , $target , $rest ) === $rest )
                       && fclose( $target ) ;

                if ( !$copied )
                {
                    return true ;
                }

                $queue[] = [ $copy , $level + 1 ] ;
            }

            $zip->close() ;
        }
    }
    finally
    {
        foreach ( $copies as $copy )
        {
            @unlink( $copy ) ;
        }
    }

    return false ;
}
