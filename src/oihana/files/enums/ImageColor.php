<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * Color names Imagick understands (`new ImagickPixel( ImageColor::TRANSPARENT )`).
 *
 * Ex: ImageColor::TRANSPARENT -> 'transparent'
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ImageColor
{
    use ConstantsTrait ;

    public const string BLACK       = 'black'       ;
    public const string RED         = 'red'         ;
    public const string TRANSPARENT = 'transparent' ;
    public const string WHITE       = 'white'       ;
}
