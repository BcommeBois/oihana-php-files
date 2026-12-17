<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The four sides of a coordinate, as the EXIF writes them beside a latitude or a longitude.
 *
 * Ex: CompassPoint::WEST -> 'W'
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class CompassPoint
{
    use ConstantsTrait ;

    /**
     * East of Greenwich : a positive longitude.
     */
    public const string EAST = 'E' ;

    /**
     * North of the equator : a positive latitude.
     */
    public const string NORTH = 'N' ;

    /**
     * South of the equator : a negative latitude.
     */
    public const string SOUTH = 'S' ;

    /**
     * West of Greenwich : a negative longitude.
     */
    public const string WEST = 'W' ;
}
