<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;
use InvalidArgumentException ;

use oihana\files\enums\ImageFit ;

/**
 * Fits an image into a box : the whole image made smaller ({@see ImageFit::CONTAIN}), or the box filled and the
 * image cut around its center ({@see ImageFit::COVER}).
 *
 * The size comes from {@see fitDimensions()} : an image is **never made larger**, and one that already has the size
 * asked for is given back untouched. For a cover, the part of the image with the proportions of the box is cut around
 * the center first, then made smaller. The resampling is Lanczos, the filter of a sharp reduction.
 *
 * Turn the image upright before ({@see orientImage()}) : a box is read on the image as it is stored. The image is
 * changed in place — its current frame only —, and returned for chaining.
 *
 * ```php
 * use oihana\files\enums\ImageFit ;
 * use function oihana\files\images\fitImage ;
 * use function oihana\files\images\orientImage ;
 * use function oihana\files\images\writeImage ;
 *
 * $image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ;      // 4032 × 3024
 *
 * writeImage( fitImage( clone $image , 640 ) , '/var/cache/photo-640.webp' ) ;                        // 640 × 480
 * writeImage( fitImage( clone $image , 160 , 160 , ImageFit::COVER ) , '/var/cache/photo-thumb.webp' ) ; // 160 × 160
 * ```
 *
 * @param Imagick  $image     The image to fit.
 * @param int      $boxWidth  The width of the box, in pixels.
 * @param int|null $boxHeight The height of the box, in pixels ; `null` for none (contain) or a square (cover).
 * @param string   $fit       One of {@see ImageFit}. Default {@see ImageFit::CONTAIN}.
 *
 * @return Imagick The same image, fitted.
 *
 * @throws InvalidArgumentException When a size is not a positive number, or the fit is not one of {@see ImageFit}.
 * @throws ImagickException         If Imagick cannot cut or resample the image.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function fitImage( Imagick $image , int $boxWidth , ?int $boxHeight = null , string $fit = ImageFit::CONTAIN ) :Imagick
{
    $width  = $image->getImageWidth()  ;
    $height = $image->getImageHeight() ;

    [ $targetWidth , $targetHeight ] = fitDimensions( $width , $height , $boxWidth , $boxHeight , $fit ) ;

    if ( $fit === ImageFit::COVER )
    {
        $ratio = $targetWidth / $targetHeight ;

        if ( $width / $height > $ratio )
        {
            $cropWidth  = max( 1 , (int) round( $height * $ratio ) ) ;
            $cropHeight = $height ;
        }
        else
        {
            $cropWidth  = $width ;
            $cropHeight = max( 1 , (int) round( $width / $ratio ) ) ;
        }

        if ( $cropWidth !== $width || $cropHeight !== $height )
        {
            $image->cropImage( $cropWidth , $cropHeight , intdiv( $width - $cropWidth , 2 ) , intdiv( $height - $cropHeight , 2 ) ) ;
            $image->setImagePage( 0 , 0 , 0 , 0 ) ;
        }
    }

    if ( $image->getImageWidth() !== $targetWidth || $image->getImageHeight() !== $targetHeight )
    {
        $image->resizeImage( $targetWidth , $targetHeight , Imagick::FILTER_LANCZOS , 1 ) ;
    }

    return $image ;
}
