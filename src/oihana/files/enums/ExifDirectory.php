<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The directories of an EXIF block, as {@see \oihana\files\images\readExifProfile()} names them : the main one, the
 * one of the photo, the one of the position.
 *
 * Ex: ExifDirectory::GPS -> 'gps'
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ExifDirectory
{
    use ConstantsTrait ;

    /**
     * The directory of the photo : the date of the shot, its settings.
     */
    public const string EXIF = 'exif' ;

    /**
     * The directory of the position : latitude, longitude, altitude.
     */
    public const string GPS = 'gps' ;

    /**
     * The main directory (IFD0) : the camera, the orientation, the author.
     */
    public const string MAIN = 'main' ;
}
