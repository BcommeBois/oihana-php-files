<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The options of {@see \oihana\files\images\writeImage()}.
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class WriteImageOption
{
    use ConstantsTrait ;

    /**
     * The default format of the written image.
     */
    public const string DEFAULT_FORMAT = ImageFormat::WEBP ;

    /**
     * The default permissions of the written file.
     */
    public const int DEFAULT_PERMISSIONS = 0644 ;

    /**
     * The default compression quality, from 1 to 100.
     */
    public const int DEFAULT_QUALITY = 80 ;

    /**
     * The format of the written image, a value of {@see ImageFormat} (default: `webp`).
     */
    public const string FORMAT = 'format' ;

    /**
     * Keeps the color profile (ICC) when the hidden data are removed (default: true).
     */
    public const string KEEP_COLOR_PROFILE = 'keepColorProfile' ;

    /**
     * The permissions of the written file (default: 0644).
     */
    public const string PERMISSIONS = 'permissions' ;

    /**
     * The compression quality, from 1 to 100 (default: 80).
     */
    public const string QUALITY = 'quality' ;

    /**
     * Removes the hidden data of the image — position, camera, date — before it is written (default: true).
     */
    public const string STRIP = 'strip' ;
}
