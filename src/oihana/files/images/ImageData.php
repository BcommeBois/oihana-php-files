<?php

namespace oihana\files\images ;

/**
 * What a photo tells of itself, beside its pixels : where and when it was taken, with what, by whom, and what it shows.
 *
 * Read by {@see readImageData()} from the EXIF and IPTC blocks of the file. A value the file does not give, or gives
 * unreadable, is `null` — an empty list for the keywords. The position comes whole or not at all : a latitude without
 * its longitude is no position.
 *
 * ```php
 * $data = readImageData( $image ) ;
 *
 * $data->latitude ;    // 43.6047
 * $data->dateCreated ; // '2026-05-14T10:32:07+02:00'
 * $data->keywords ;    // [ 'facade' , 'larch' ]
 * ```
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
final readonly class ImageData
{
    /**
     * Creates the data of a photo.
     *
     * @param float|null   $latitude    The latitude, in decimal degrees, negative to the south.
     * @param float|null   $longitude   The longitude, in decimal degrees, negative to the west.
     * @param float|null   $altitude    The altitude, in metres, negative below the sea level ; only with a position.
     * @param string|null  $dateCreated The date of the shot, ISO 8601 (`2026-05-14T10:32:07`), with its offset when
     *                                  the camera wrote it (`2026-05-14T10:32:07+02:00`).
     * @param string|null  $make        The maker of the camera.
     * @param string|null  $model       The model of the camera.
     * @param string|null  $author      The author of the photo.
     * @param string|null  $copyright   The copyright notice.
     * @param string|null  $caption     The caption.
     * @param list<string> $keywords    The keywords.
     * @param int|null     $orientation The turn the photo needs to be seen upright, 1 (none) to 8.
     */
    public function __construct
    (
        public ?float  $latitude    = null ,
        public ?float  $longitude   = null ,
        public ?float  $altitude    = null ,
        public ?string $dateCreated = null ,
        public ?string $make        = null ,
        public ?string $model       = null ,
        public ?string $author      = null ,
        public ?string $copyright   = null ,
        public ?string $caption     = null ,
        public array   $keywords    = [] ,
        public ?int    $orientation = null ,
    )
    {
    }

    /**
     * Whether the photo gives its position.
     *
     * @return bool
     */
    public function hasLocation() :bool
    {
        return $this->latitude !== null && $this->longitude !== null ;
    }

    /**
     * Whether the photo is seen on its side : its width and its height are to be swapped once upright.
     *
     * @return bool
     */
    public function isTurned() :bool
    {
        return $this->orientation !== null && $this->orientation >= 5 && $this->orientation <= 8 ;
    }
}
