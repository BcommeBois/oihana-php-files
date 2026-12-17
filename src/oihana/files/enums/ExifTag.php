<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The EXIF tags a photo is read for, by their number. A number means something only in its directory
 * ({@see ExifDirectory}) : the tags of the position are numbered from 1 in their own.
 *
 * Ex: ExifTag::MAKE -> 0x010F
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ExifTag
{
    use ConstantsTrait ;

    /**
     * The author of the photo — main directory.
     */
    public const int ARTIST = 0x013B ;

    /**
     * The copyright notice — main directory.
     */
    public const int COPYRIGHT = 0x8298 ;

    /**
     * The date and the time of the shot, `YYYY:MM:DD HH:MM:SS`, without its offset — EXIF directory.
     */
    public const int DATE_TIME_ORIGINAL = 0x9003 ;

    /**
     * The place of the EXIF directory — main directory.
     */
    public const int EXIF_DIRECTORY = 0x8769 ;

    /**
     * The altitude, in metres — GPS directory.
     */
    public const int GPS_ALTITUDE = 0x0006 ;

    /**
     * 0 above the sea level, 1 below — GPS directory.
     */
    public const int GPS_ALTITUDE_REF = 0x0005 ;

    /**
     * The place of the GPS directory — main directory.
     */
    public const int GPS_DIRECTORY = 0x8825 ;

    /**
     * The latitude : degrees, minutes, seconds — GPS directory.
     */
    public const int GPS_LATITUDE = 0x0002 ;

    /**
     * `N` or `S` — GPS directory.
     */
    public const int GPS_LATITUDE_REF = 0x0001 ;

    /**
     * The longitude : degrees, minutes, seconds — GPS directory.
     */
    public const int GPS_LONGITUDE = 0x0004 ;

    /**
     * `E` or `W` — GPS directory.
     */
    public const int GPS_LONGITUDE_REF = 0x0003 ;

    /**
     * A description of the photo — main directory.
     */
    public const int IMAGE_DESCRIPTION = 0x010E ;

    /**
     * The maker of the camera — main directory.
     */
    public const int MAKE = 0x010F ;

    /**
     * The model of the camera — main directory.
     */
    public const int MODEL = 0x0110 ;

    /**
     * The offset of the date of the shot from UTC, `+02:00` — EXIF directory.
     */
    public const int OFFSET_TIME_ORIGINAL = 0x9011 ;

    /**
     * The turn the photo needs to be seen upright, 1 to 8 — main directory.
     */
    public const int ORIENTATION = 0x0112 ;
}
