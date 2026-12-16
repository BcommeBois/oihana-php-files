<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;
use ImagickPixel ;

use oihana\files\enums\ImageColor ;

/**
 * Turns an image upright, as the camera that took it meant it to be seen.
 *
 * A camera often stores a photo lying on its side, and writes in the file the turn it needs (the
 * EXIF orientation : a mirror, a half turn, a quarter turn…). A browser reads it ; a copy made
 * without it comes out on its side. This function moves the pixels the way the orientation asks,
 * then marks the image as upright, so that a second pass turns nothing.
 *
 * The eight orientations are written with operations every version of the `imagick` extension
 * knows — not with `Imagick::autoOrient()`, which some versions lack. An image without an
 * orientation, or already upright, is given back untouched.
 *
 * The image is changed in place, and returned for chaining.
 *
 * ```php
 * use function oihana\files\images\orientImage ;
 *
 * $image = new Imagick( '/var/uploads/photo.jpg' ) ; // 4032 × 3024, "turn 90° clockwise"
 * orientImage( $image ) ;                            // 3024 × 4032, upright
 * ```
 *
 * @param Imagick $image The image to turn upright.
 *
 * @return Imagick The same image, upright.
 *
 * @throws ImagickException If Imagick cannot move the pixels.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function orientImage( Imagick $image ) :Imagick
{
    $transparent = new ImagickPixel( ImageColor::TRANSPARENT ) ;

    switch( $image->getImageOrientation() )
    {
        case Imagick::ORIENTATION_TOPRIGHT :
        {
            $image->flopImage() ;
            break ;
        }
        case Imagick::ORIENTATION_BOTTOMRIGHT :
        {
            $image->rotateImage( $transparent , 180 ) ;
            break ;
        }
        case Imagick::ORIENTATION_BOTTOMLEFT :
        {
            $image->flipImage() ;
            break ;
        }
        case Imagick::ORIENTATION_LEFTTOP :
        {
            $image->transposeImage() ;
            break ;
        }
        case Imagick::ORIENTATION_RIGHTTOP :
        {
            $image->rotateImage( $transparent , 90 ) ;
            break ;
        }
        case Imagick::ORIENTATION_RIGHTBOTTOM :
        {
            $image->transverseImage() ;
            break ;
        }
        case Imagick::ORIENTATION_LEFTBOTTOM :
        {
            $image->rotateImage( $transparent , 270 ) ;
            break ;
        }
        default :
        {
            return $image ;
        }
    }

    $image->setImageOrientation( Imagick::ORIENTATION_TOPLEFT ) ;

    return $image ;
}
