<?php

namespace oihana\files\toml ;

/**
 * The index of the line where a value that begins at `$lines[$index]`, at `$offset`, ends.
 *
 * Brackets and braces are counted outside strings; a `#` outside a string ends the line. A
 * multi-line string, `"""` or `'''`, runs until it is closed. A value that never closes ends with
 * the document.
 *
 * Used by {@see removeTomlValue()} to remove a whole value, and to step over the lines of the
 * values it does not remove.
 *
 * @param list<string> $lines  The lines of the document.
 * @param int          $index  The line where the value begins.
 * @param int          $offset The position, in that line, just after the `=`.
 *
 * @return int The index of the value's last line.
 *
 * @example
 * ```php
 * use function oihana\files\toml\tomlValueEnd;
 *
 * $lines = [ 'list = [' , '    "a" ,' , ']' , 'next = 1' ] ;
 *
 * echo tomlValueEnd( $lines , 0 , 6 ) ; // 2
 * ```
 *
 * @package oihana\files\toml
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.7.0
 */
function tomlValueEnd( array $lines , int $index , int $offset ) :int
{
    $depth  = 0 ;
    $string = null ;
    $count  = count( $lines ) ;

    for ( $current = $index ; $current < $count ; $current++ )
    {
        $line   = $lines[ $current ] ;
        $length = strlen( $line ) ;

        for ( $at = $current === $index ? $offset : 0 ; $at < $length ; $at++ )
        {
            $char = $line[ $at ] ;

            if ( $string === null )
            {
                if ( $char === '#' )
                {
                    break ;
                }

                $three = substr( $line , $at , 3 ) ;

                if ( $three === '"""' || $three === "'''" )
                {
                    $string = $three ;
                    $at += 2 ;
                }
                elseif ( $char === '"' || $char === "'" )
                {
                    $string = $char ;
                }
                elseif ( $char === '[' || $char === '{' )
                {
                    $depth++ ;
                }
                elseif ( $char === ']' || $char === '}' )
                {
                    $depth-- ;
                }

                continue ;
            }

            if ( ( $string === '"' || $string === '"""' ) && $char === '\\' )
            {
                $at++ ;

                continue ;
            }

            if ( strlen( $string ) === 3 && substr( $line , $at , 3 ) === $string )
            {
                $string = null ;
                $at += 2 ;
            }
            elseif ( strlen( $string ) === 1 && $char === $string )
            {
                $string = null ;
            }
        }

        // A single-line string cannot cross a line: one left open is closed here.

        if ( $string === '"' || $string === "'" )
        {
            $string = null ;
        }

        if ( $string === null && $depth <= 0 )
        {
            return $current ;
        }
    }

    return $count - 1 ;
}
