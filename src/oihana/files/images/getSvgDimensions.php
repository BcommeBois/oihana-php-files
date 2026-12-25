<?php

namespace oihana\files\images ;

use oihana\files\exceptions\FileException ;

use function oihana\files\assertFile ;

/**
 * Returns the width and the height a SVG is drawn with, as its file tells them.
 *
 * A SVG has no pixels : it is drawn at any size without loss. These numbers give its **shape** — how much wider than high it
 * is —, in the units of the drawing. They are read in this order :
 *
 * 1. the attributes `width` and `height` of its root, when both are there, above zero, in pixels or without a unit ;
 * 2. else the last two numbers of its `viewBox`. A percentage, an `em` or a millimetre is not a number of pixels : the
 *    `viewBox` tells the shape better.
 *
 * Each side is rounded, and is 1 at least. A side over a million tells nothing of a drawing : it is not taken.
 *
 * The file is read whole, in memory : a caller who does not trust its size checks it first. {@see getImageDimensions()}
 * measures an image made of pixels.
 *
 * ```php
 * use function oihana\files\images\getSvgDimensions ;
 *
 * getSvgDimensions( '/tmp/logo.svg'  ) ; // [ 246 , 80 ] : <svg viewBox="0 0 246 80">
 * getSvgDimensions( '/tmp/arrow.svg' ) ; // [ 48  , 48 ] : <svg width="48px" height="48px" viewBox="0 0 24 24">
 * getSvgDimensions( '/tmp/blank.svg' ) ; // null         : <svg>
 * ```
 *
 * @param string $file The path of the file.
 *
 * @return array{0: int, 1: int}|null The width and the height, or `null` when the file is not a SVG, or does not tell them.
 *
 * @throws FileException When the file does not exist or cannot be read.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @see https://www.w3.org/TR/SVG2/coords.html#ViewBoxAttribute
 */
function getSvgDimensions( string $file ) :?array
{
    assertFile( $file ) ;

    $root = readSvg( $file )?->documentElement ;

    if ( $root === null )
    {
        return null ;
    }

    $side = static function( string $text ) :?int
    {
        $text   = trim( $text ) ;
        $number = is_numeric( $text ) ? (float) $text : 0.0 ;

        return $number > 0 && $number <= 1_000_000 ? max( 1 , (int) round( $number ) ) : null ;
    } ;

    $pixels = static fn( string $name ) :?int => $side( (string) preg_replace( '~px\s*$~i' , '' , $root->getAttribute( $name ) ) ) ;

    $width  = $pixels( 'width'  ) ;
    $height = $pixels( 'height' ) ;

    if ( $width === null || $height === null )
    {
        $box = preg_split( '~\s*,\s*|\s+~' , trim( $root->getAttribute( 'viewBox' ) ) ) ;

        if ( $box === false || count( $box ) !== 4 )
        {
            return null ;
        }

        $width  = $side( $box[ 2 ] ) ;
        $height = $side( $box[ 3 ] ) ;
    }

    return $width === null || $height === null ? null : [ $width , $height ] ;
}
