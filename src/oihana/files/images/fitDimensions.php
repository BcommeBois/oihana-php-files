<?php

namespace oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\ImageFit ;

/**
 * Returns the width and the height of an image once fitted into a box, without the image.
 *
 * - {@see ImageFit::CONTAIN} : the image is made smaller until it holds in the box, its proportions kept. A box
 *   without a height limits the width only.
 * - {@see ImageFit::COVER} : the result has the proportions of the box ; it is the box itself, or smaller when the
 *   image cannot fill it. A box without a height is a square.
 *
 * An image is **never made larger** : one that already holds in the box keeps its size. Each side is one pixel at
 * least. The same arithmetic as {@see fitImage()}, which is how a list of copies tells their sizes without opening
 * a single file.
 *
 * ```php
 * use oihana\files\enums\ImageFit ;
 * use function oihana\files\images\fitDimensions ;
 *
 * fitDimensions( 4032 , 3024 , 640 ) ;                        // [ 640 , 480 ]
 * fitDimensions( 4032 , 3024 , 160 , 160 , ImageFit::COVER ) ; // [ 160 , 160 ]
 * fitDimensions( 120 , 90 , 640 ) ;                           // [ 120 , 90 ] — never larger
 * fitDimensions( 120 , 90 , 160 , 160 , ImageFit::COVER ) ;    // [ 90 , 90 ]
 * ```
 *
 * @param int         $width     The width of the image, in pixels.
 * @param int         $height    The height of the image, in pixels.
 * @param int         $boxWidth  The width of the box, in pixels.
 * @param int|null    $boxHeight The height of the box, in pixels ; `null` for none (contain) or a square (cover).
 * @param string      $fit       One of {@see ImageFit}. Default {@see ImageFit::CONTAIN}.
 *
 * @return array{0: int, 1: int} The width and the height, in pixels.
 *
 * @throws InvalidArgumentException When a size is not a positive number, or the fit is not one of {@see ImageFit}.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function fitDimensions( int $width , int $height , int $boxWidth , ?int $boxHeight = null , string $fit = ImageFit::CONTAIN ) :array
{
    if ( $width < 1 || $height < 1 || $boxWidth < 1 || ( $boxHeight !== null && $boxHeight < 1 ) )
    {
        throw new InvalidArgumentException( 'The sizes of an image and of its box must be positive numbers of pixels.' ) ;
    }

    $side = static fn( float $value ) :int => max( 1 , (int) round( $value ) ) ;

    switch ( $fit )
    {
        case ImageFit::CONTAIN :
        {
            $scale = min( 1.0 , $boxWidth / $width , $boxHeight === null ? 1.0 : $boxHeight / $height ) ;

            return $scale >= 1.0 ? [ $width , $height ] : [ $side( $width * $scale ) , $side( $height * $scale ) ] ;
        }
        case ImageFit::COVER :
        {
            $boxHeight ??= $boxWidth ;

            $scale = min( 1.0 , $width / $boxWidth , $height / $boxHeight ) ;

            return [ $side( $boxWidth * $scale ) , $side( $boxHeight * $scale ) ] ;
        }
        default :
        {
            throw new InvalidArgumentException( sprintf( 'The fit "%s" is not one of %s.' , $fit , implode( ', ' , [ ImageFit::CONTAIN , ImageFit::COVER ] ) ) ) ;
        }
    }
}
