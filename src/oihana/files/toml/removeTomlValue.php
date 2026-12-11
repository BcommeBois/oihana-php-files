<?php

namespace oihana\files\toml ;

/**
 * Removes a key from a TOML document, inside one table only, keeping the rest of the text.
 *
 * The removal is anchored to the requested `[section]`, as {@see setTomlValue()} is: the same key
 * name often recurs across tables, and only the one between that header and the next is removed.
 *
 * The document is edited as text, not parsed and written back, so nothing else moves. The whole
 * value goes, whatever its type and however many lines it spans: a string, a number, a boolean,
 * an inline table, an array written over several lines, a multi-line string. Brackets, braces and
 * `#` inside a string are not taken for the end of the value, and a line of an array that begins
 * with `[` is not taken for a table header. A comment on the lines above the key stays: what it
 * describes cannot be told from the text. Line endings follow the document's.
 *
 * A key that is not there leaves the document as it is.
 *
 * @param string      $content The TOML document.
 * @param string|null $section The table name (e.g. `server`, or `app.server`), compared without
 *                             regard to case; null for the root table, above the first header.
 * @param string      $key     The key to remove, written as in the document (a bare key).
 *
 * @return string The document without the key.
 *
 * @example
 * ```php
 * use function oihana\files\toml\removeTomlValue;
 *
 * $toml = <<<TOML
 * [server]
 * domain = "example.com"
 * aliases = [
 *     "example.org" ,
 *     "www.example.org" ,
 * ]
 * php = "8.5"
 * TOML;
 *
 * echo removeTomlValue( $toml , 'server' , 'aliases' ) ;
 * // [server]
 * // domain = "example.com"
 * // php = "8.5"
 * ```
 *
 * @package oihana\files\toml
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.7.0
 */
function removeTomlValue( string $content , ?string $section , string $key ) :string
{
    $lines     = preg_split( '/\R/' , $content ) ;
    $eol       = str_contains( $content , "\r\n" ) ? "\r\n" : "\n" ;
    $target    = $section === null ? null : strtolower( $section ) ;
    $inSection = $target === null ;
    $count     = count( $lines ) ;

    $wanted = '/^\s*' . preg_quote( $key , '/' ) . '\s*=/' ;

    for ( $index = 0 ; $index < $count ; $index++ )
    {
        $line = $lines[ $index ] ;

        // A table header: [server], [app.server], [[servers]].

        if ( preg_match( '/^\s*\[\[?\s*([^]]+?)\s*]]?\s*(#.*)?$/' , $line , $matches ) )
        {
            $inSection = strtolower( $matches[ 1 ] ) === $target ;

            continue ;
        }

        // A key: its value is read to its end, so the lines of a value written over several
        // lines are never taken for a header or for another key.

        $equals = preg_match( '/^\s*[^#\s=\[][^=]*=/' , $line , $matches ) ? strlen( $matches[ 0 ] ) : null ;

        if ( $equals === null )
        {
            continue ;
        }

        $last = tomlValueEnd( $lines , $index , $equals ) ;

        if ( $inSection && preg_match( $wanted , $line ) )
        {
            array_splice( $lines , $index , $last - $index + 1 ) ;

            return implode( $eol , $lines ) ;
        }

        $index = $last ;
    }

    return $content ;
}
