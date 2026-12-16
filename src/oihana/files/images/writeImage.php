<?php

namespace oihana\files\images ;

use Imagick ;
use ImagickException ;
use InvalidArgumentException ;

use oihana\enums\Char ;
use oihana\files\enums\WriteImageOption ;
use oihana\files\exceptions\DirectoryException ;
use oihana\files\exceptions\FileException ;

use function oihana\files\writeFileAtomic ;

/**
 * Writes an image to a file, in a format and a quality, without a reader ever seeing it half written.
 *
 * The image is encoded in memory, then written by {@see writeFileAtomic()} : a temporary file in
 * the same directory, renamed over the destination. The directory is created when it is missing.
 *
 * **The hidden data are removed by default** ({@see stripImageMetadata()}) : a copy written to be
 * served never carries the position where the photo was taken unless it is asked for, with
 * {@see WriteImageOption::STRIP} set to `false`. The color profile is kept, unless
 * {@see WriteImageOption::KEEP_COLOR_PROFILE} is `false`.
 *
 * The image given is left untouched : the work is done on a copy of it.
 *
 * ```php
 * use oihana\files\enums\WriteImageOption ;
 * use function oihana\files\images\orientImage ;
 * use function oihana\files\images\writeImage ;
 *
 * $image = orientImage( new Imagick( '/var/uploads/photo.jpg' ) ) ;
 * $image->thumbnailImage( 640 , 0 ) ;
 *
 * writeImage( $image , '/var/cache/photos/photo-640.webp' ) ;
 * writeImage( $image , '/var/cache/photos/photo-640.jpg' , [ WriteImageOption::FORMAT => 'jpg' , WriteImageOption::QUALITY => 70 ] ) ;
 * ```
 *
 * @param Imagick              $image   The image to write.
 * @param string               $file    The path of the file to write.
 * @param array<string, mixed> $options The options, keyed by {@see WriteImageOption} :
 *                                      - {@see WriteImageOption::FORMAT}             : string (default `webp`)
 *                                      - {@see WriteImageOption::QUALITY}            : int, 1 to 100 (default 80)
 *                                      - {@see WriteImageOption::STRIP}              : bool (default true)
 *                                      - {@see WriteImageOption::KEEP_COLOR_PROFILE} : bool (default true)
 *                                      - {@see WriteImageOption::PERMISSIONS}        : int (default 0644)
 *
 * @return string The path of the written file.
 *
 * @throws InvalidArgumentException If the format is empty or the quality is not an integer from 1 to 100.
 * @throws ImagickException         If Imagick does not know the format or cannot encode the image.
 * @throws FileException            If the file cannot be written.
 * @throws DirectoryException       If the directory cannot be created.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function writeImage( Imagick $image , string $file , array $options = [] ) :string
{
    $format           = $options[ WriteImageOption::FORMAT             ] ?? WriteImageOption::DEFAULT_FORMAT ;
    $quality          = $options[ WriteImageOption::QUALITY            ] ?? WriteImageOption::DEFAULT_QUALITY ;
    $strip            = $options[ WriteImageOption::STRIP              ] ?? true ;
    $keepColorProfile = $options[ WriteImageOption::KEEP_COLOR_PROFILE ] ?? true ;
    $permissions      = $options[ WriteImageOption::PERMISSIONS        ] ?? WriteImageOption::DEFAULT_PERMISSIONS ;

    if( !is_string( $format ) || trim( $format ) === Char::EMPTY )
    {
        throw new InvalidArgumentException( 'The format of the image to write is empty.' ) ;
    }

    if( !is_int( $quality ) || $quality < 1 || $quality > 100 )
    {
        throw new InvalidArgumentException( 'The quality of the image to write must be an integer from 1 to 100.' ) ;
    }

    $copy = clone $image ;

    try
    {
        if( $strip !== false )
        {
            stripImageMetadata( $copy , $keepColorProfile !== false ) ;
        }

        $copy->setImageFormat( strtolower( trim( $format ) ) ) ;
        $copy->setImageCompressionQuality( $quality ) ;

        return writeFileAtomic( $file , $copy->getImageBlob() , is_int( $permissions ) ? $permissions : WriteImageOption::DEFAULT_PERMISSIONS ) ;
    }
    finally
    {
        $copy->clear() ;
    }
}
