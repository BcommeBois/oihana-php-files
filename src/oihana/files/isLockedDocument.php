<?php

namespace oihana\files ;

use ZipArchive ;

use oihana\enums\Char ;

/**
 * Tells whether an office document asks for a password: no program can look into it, and an antivirus may call it clean.
 *
 * - A Word, Excel or PowerPoint document is read by its container: the package of a recent one, the flag or the record
 *   that announces the password in an older one.
 * - An OpenDocument text, sheet or slide says in its manifest that its parts are encrypted.
 *
 * Any other file gives `false`, an archive or a PDF with a password included.
 * {@see \oihana\files\archive\isOpaqueArchive()} tells such an archive.
 *
 * The function never throws: it returns `false` when the path is not a file, or when the file cannot be read.
 *
 * @param string $file The path of the document. An older Office document is read whole, in memory.
 *
 * @return bool `true` when the document opens with a password.
 *
 * @package oihana\files
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @example
 * ```php
 * use function oihana\files\isLockedDocument ;
 *
 * isLockedDocument( '/path/to/prices.xlsx' ) ; // true : it opens with a password
 * isLockedDocument( '/path/to/letter.docx' ) ; // false
 * isLockedDocument( '/path/to/missing'     ) ; // false
 * ```
 */
function isLockedDocument( string $file ) :bool
{
    $head = is_file( $file ) ? (string) @file_get_contents( $file , length : 8 ) : Char::EMPTY ;

    if ( str_starts_with( $head , "PK\x03\x04" ) )
    {
        $zip = new ZipArchive() ;

        if ( $zip->open( $file , ZipArchive::RDONLY ) !== true )
        {
            return false ;
        }

        // A manifest is a few kilobytes: what a trapped one would unfold to is not read.

        $manifest = (string) $zip->getFromName( 'META-INF/manifest.xml' , 1024 ** 2 ) ;

        $zip->close() ;

        return str_contains( $manifest , 'encryption-data' ) ;
    }

    if ( $head !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" )
    {
        return false ;
    }

    $content = (string) @file_get_contents( $file ) ;

    // The streams of the container that hold a document with a password: their names are in UTF-16, a zero after each letter.

    foreach ( [ 'EncryptedPackage' , 'EncryptedSummary' ] as $stream )
    {
        if ( str_contains( $content , implode( "\0" , str_split( $stream ) ) . "\0" ) )
        {
            return true ;
        }
    }

    // Word: a document starts a sector of the container, and a bit of its head says it is encrypted.

    for ( $at = strpos( $content , "\xEC\xA5" ) ; $at !== false ; $at = strpos( $content , "\xEC\xA5" , $at + 2 ) )
    {
        if ( $at % 512 === 0 && ( ord( $content[ $at + 11 ] ?? "\0" ) & 1 ) === 1 )
        {
            return true ;
        }
    }

    // Excel: the record of the password follows the first one of the book, or the one that protects it from writing. A
    // content the pattern cannot be tried on is told locked.

    return preg_match( '/\x09\x08[\x08\x10]\x00\x00[\x05\x06]\x05\x00(?:.{4}|.{12})(?:\x86\x00\x00\x00)?\x2F\x00[^\x00]\x00/s' , $content ) !== 0 ;
}
