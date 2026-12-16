<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;

use oihana\files\exceptions\FileException ;

use function oihana\files\assertFile ;

/**
 * Returns the width and the height of an image, upright, without decoding its pixels.
 *
 * The image is only *pinged* : Imagick reads its header, not its pixels, so an image of 30 000 × 30 000
 * pixels costs no more memory than a thumbnail — which is what lets a caller refuse such an image before
 * anything decodes it.
 *
 * The dimensions are those of the image **upright** : a photo taken in portrait, stored on its side with
 * an EXIF orientation from 5 to 8, gives its height as its width — the dimensions it shows once turned by
 * {@see orientImage()}. For an image of several frames (an animation), the first frame is measured.
 *
 * @param string $file The path of the image.
 *
 * @return array{0: int, 1: int}|null The width and the height in pixels, or `null` when the file is not an image Imagick can read.
 *
 * @throws FileException When the file does not exist or cannot be read.
 *
 * @example
 * ```php
 * use function oihana\files\images\getImageDimensions ;
 *
 * [ $width , $height ] = getImageDimensions( '/tmp/portrait.jpg' ) ?? [ 0 , 0 ] ;
 * // 3000, 4000 : stored as 4000 × 3000 with the orientation 6, shown upright
 *
 * getImageDimensions( '/tmp/notes.txt' ) ; // null
 * ```
 *
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 * @package oihana\files\images
 */
function getImageDimensions( string $file ) :?array
{
    assertFile( $file ) ;

    $image = new Imagick() ;

    try
    {
        $image->pingImage( $file ) ;

        $width  = $image->getImageWidth()  ;
        $height = $image->getImageHeight() ;

        if ( $width <= 0 || $height <= 0 )
        {
            return null ;
        }

        $sideways = in_array
        (
            $image->getImageOrientation() ,
            [
                Imagick::ORIENTATION_LEFTTOP     ,
                Imagick::ORIENTATION_RIGHTTOP    ,
                Imagick::ORIENTATION_RIGHTBOTTOM ,
                Imagick::ORIENTATION_LEFTBOTTOM  ,
            ] ,
            true
        ) ;

        return $sideways ? [ $height , $width ] : [ $width , $height ] ;
    }
    catch ( ImagickException )
    {
        return null ;
    }
    finally
    {
        $image->clear() ;
    }
}
