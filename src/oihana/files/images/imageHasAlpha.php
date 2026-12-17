<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;

/**
 * Tells whether an image has transparency : an alpha channel with at least one pixel that is not fully opaque.
 *
 * An alpha channel alone is not enough — many PNG files carry one where every pixel is opaque. The format of a copy
 * hangs on the answer : a transparent image needs a format that keeps transparency (PNG, WebP), where a JPEG would
 * paint it black or white.
 *
 * ```php
 * use function oihana\files\images\imageHasAlpha ;
 *
 * imageHasAlpha( new Imagick( '/var/uploads/logo.png' ) ) ;  // true : a transparent background
 * imageHasAlpha( new Imagick( '/var/uploads/photo.jpg' ) ) ; // false
 * ```
 *
 * @param Imagick $image The image.
 *
 * @return bool True when one pixel at least is not fully opaque.
 *
 * @throws ImagickException If Imagick cannot measure the alpha channel.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function imageHasAlpha( Imagick $image ) :bool
{
    if ( !$image->getImageAlphaChannel() )
    {
        return false ;
    }

    $range = $image->getImageChannelRange( Imagick::CHANNEL_ALPHA ) ;

    return $range[ 'minima' ] < Imagick::getQuantumRange()[ 'quantumRangeLong' ] ;
}
