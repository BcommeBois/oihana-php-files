<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The blocks of data an image can carry beside its pixels, named as Imagick names them
 * (`Imagick::getImageProfiles()`, `Imagick::profileImage()`).
 *
 * Ex: ImageProfile::ICC -> 'icc'
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ImageProfile
{
    use ConstantsTrait ;

    /**
     * What the camera wrote : the orientation, the date, the camera, often the GPS position.
     */
    public const string EXIF = 'exif' ;

    /**
     * The color profile : how the colors of the pixels are to be read.
     */
    public const string ICC = 'icc' ;

    /**
     * The press data : a caption, an author, a copyright.
     */
    public const string IPTC = 'iptc' ;

    /**
     * The extensible data (Adobe XMP), which can repeat the EXIF ones, the position among them.
     */
    public const string XMP = 'xmp' ;
}
