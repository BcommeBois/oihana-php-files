<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The types of value of an EXIF entry (TIFF 6.0), by their number.
 *
 * Ex: ExifType::RATIONAL -> 5
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ExifType
{
    use ConstantsTrait ;

    /**
     * Text, ended by a NUL byte.
     */
    public const int ASCII = 2 ;

    /**
     * An unsigned integer of 8 bits.
     */
    public const int BYTE = 1 ;

    /**
     * An unsigned integer of 32 bits.
     */
    public const int LONG = 4 ;

    /**
     * Two unsigned integers of 32 bits : a numerator, a denominator.
     */
    public const int RATIONAL = 5 ;

    /**
     * An unsigned integer of 16 bits.
     */
    public const int SHORT = 3 ;

    /**
     * A signed integer of 32 bits.
     */
    public const int SLONG = 9 ;

    /**
     * Two signed integers of 32 bits : a numerator, a denominator.
     */
    public const int SRATIONAL = 10 ;

    /**
     * Bytes, read as they are.
     */
    public const int UNDEFINED = 7 ;

    /**
     * The bytes of one value of each type.
     */
    public const array SIZES =
    [
        self::BYTE      => 1 ,
        self::ASCII     => 1 ,
        self::SHORT     => 2 ,
        self::LONG      => 4 ,
        self::RATIONAL  => 8 ,
        self::UNDEFINED => 1 ,
        self::SLONG     => 4 ,
        self::SRATIONAL => 8 ,
    ] ;
}
