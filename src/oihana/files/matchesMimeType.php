<?php

namespace oihana\files ;

use oihana\enums\Char ;
use oihana\files\enums\ImageMimeType ;

/**
 * Indicates whether a MIME type is one of a list of accepted types, where a type may end with a wildcard.
 *
 * `image/webp` is accepted by `image/webp` and by `image/*`. Both sides go through {@see normalizeMimeType()}
 * first : the parameters are dropped (`text/plain; charset=utf-8` is `text/plain`) and an alias is brought
 * back to the reference name of its format (`audio/x-wav` is `audio/wav`).
 *
 * A wildcard never accepts the types of `$neverByWildcard` : by default SVG, which is an image that may carry
 * a script. A list that wants SVG names `image/svg+xml` in full.
 *
 * This function compares names, it reads no file : the type is the one detected beforehand, with
 * {@see getMimeType()} — never the one a client declared, nor the one an extension suggests.
 *
 * @param string        $mimeType        The type to check, as detected in the content of a file.
 * @param array<string> $accepted        The accepted types : a full type (`image/webp`) or a wildcard (`image/*`).
 * @param array<string> $neverByWildcard The types a wildcard never accepts.
 *
 * @return bool `true` when the type is accepted.
 *
 * @example
 * ```php
 * use function oihana\files\matchesMimeType ;
 *
 * matchesMimeType( 'image/webp'    , [ 'image/*' ] ) ;                    // true
 * matchesMimeType( 'audio/x-wav'   , [ 'audio/wav' ] ) ;                  // true : an alias
 * matchesMimeType( 'image/svg+xml' , [ 'image/*' ] ) ;                    // false : SVG is never accepted by a wildcard
 * matchesMimeType( 'image/svg+xml' , [ 'image/*' , 'image/svg+xml' ] ) ;  // true : named in full
 * matchesMimeType( 'text/html'     , [ 'image/*' , 'application/pdf' ] ) ; // false
 * ```
 *
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 * @package oihana\files
 */
function matchesMimeType
(
    string $mimeType ,
    array  $accepted ,
    array  $neverByWildcard = [ ImageMimeType::SVG ]
)
:bool
{
    $mimeType = normalizeMimeType( $mimeType ) ;

    if ( $mimeType === Char::EMPTY )
    {
        return false ;
    }

    $wildcard = Char::SLASH . Char::ASTERISK ;

    $excluded = in_array( $mimeType , array_map( normalizeMimeType( ... ) , $neverByWildcard ) , true ) ;

    foreach ( $accepted as $pattern )
    {
        $pattern = strtolower( trim( $pattern ) ) ;

        if ( str_ends_with( $pattern , $wildcard ) )
        {
            $prefix = substr( $pattern , 0 , -1 ) ;

            if ( !$excluded && $prefix !== Char::SLASH && str_starts_with( $mimeType , $prefix ) )
            {
                return true ;
            }

            continue ;
        }

        if ( normalizeMimeType( $pattern ) === $mimeType )
        {
            return true ;
        }
    }

    return false ;
}
