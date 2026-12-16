<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;

use oihana\enums\Char ;
use oihana\files\enums\ImageProfile ;

/**
 * Removes the hidden data of an image : where it was taken, with which camera, when.
 *
 * The EXIF, XMP and IPTC data and the comments are removed — a GPS position among them, which must
 * never leave with a copy served to anyone. The color profile (ICC) is kept by default : without
 * it, a photo taken in a wide color space (Display P3, the one of recent phones) is shown with dull
 * colors.
 *
 * The image is changed in place, and returned for chaining.
 *
 * ```php
 * use function oihana\files\images\stripImageMetadata ;
 *
 * stripImageMetadata( $image ) ;         // no position, no camera ; the colors kept
 * stripImageMetadata( $image , false ) ; // nothing at all, the color profile too
 * ```
 *
 * @param Imagick $image            The image to clean.
 * @param bool    $keepColorProfile Keeps the color profile (ICC) of the image. Default `true`.
 *
 * @return Imagick The same image, without its hidden data.
 *
 * @throws ImagickException If Imagick cannot remove the data or put the color profile back.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function stripImageMetadata( Imagick $image , bool $keepColorProfile = true ) :Imagick
{
    $colorProfile = $keepColorProfile ? ( $image->getImageProfiles( ImageProfile::ICC , true )[ ImageProfile::ICC ] ?? null ) : null ;

    $image->stripImage() ;

    if( is_string( $colorProfile ) && $colorProfile !== Char::EMPTY )
    {
        $image->profileImage( ImageProfile::ICC , $colorProfile ) ;
    }

    return $image ;
}
