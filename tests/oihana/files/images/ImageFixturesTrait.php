<?php

namespace tests\oihana\files\images ;

use Imagick ;
use ImagickDraw ;
use ImagickDrawException;
use ImagickException;
use ImagickPixel ;

use ImagickPixelException;
use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;
use oihana\files\enums\ImageColor ;
use oihana\files\enums\ImageFormat ;
use oihana\files\enums\ImageProfile ;
use oihana\files\images\ExifEntry ;

use function oihana\files\images\buildExifProfile ;

/**
 * The images of the tests, made in memory : no photo file lives in the repository.
 */
trait ImageFixturesTrait
{
    /**
     * The name of the property where an image keeps a comment.
     */
    private const string COMMENT = 'comment' ;

    /**
     * The names of the profiles an image carries.
     *
     * @param Imagick $image
     *
     * @return list<string>
     *
     * @throws ImagickException
     */
    private static function profileNames( Imagick $image ) :array
    {
        $names = [] ;

        foreach( $image->getImageProfiles( '*' , false ) as $name )
        {
            if( is_string( $name ) )
            {
                $names[] = $name ;
            }
        }

        sort( $names ) ;
        return $names ;
    }

    /**
     * A white image with a red pixel in its first stored corner, the top-left one.
     *
     * @param int $width
     * @param int $height
     *
     * @return Imagick
     *
     * @throws ImagickException
     * @throws ImagickDrawException
     */
    private static function cornerImage( int $width = 40 , int $height = 20 ) :Imagick
    {
        $image = new Imagick() ;
        $image->newImage( $width , $height , new ImagickPixel( ImageColor::WHITE ) ) ;
        $image->setImageFormat( ImageFormat::PNG ) ;

        $point = new ImagickDraw() ;
        $point->setFillColor( new ImagickPixel( ImageColor::RED ) ) ;
        $point->point( 0 , 0 ) ;

        $image->drawImage( $point ) ;

        return $image ;
    }

    /**
     * A photo that carries what a camera writes : a position (XMP), a comment, and a color profile.
     *
     * @return Imagick
     *
     * @throws ImagickDrawException
     * @throws ImagickException
     */
    private static function photo() :Imagick
    {
        $image = self::cornerImage() ;

        $image->profileImage( ImageProfile::ICC , self::colorProfile() ) ;
        $image->profileImage
        (
            ImageProfile::XMP ,
            '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
            . '<rdf:Description xmlns:exif="http://ns.adobe.com/exif/1.0/" exif:GPSLatitude="45,30.0N" exif:GPSLongitude="1,15.0E"/>'
            . '</rdf:RDF></x:xmpmeta>'
        ) ;
        $image->setImageProperty( self::COMMENT , 'a secret place' ) ;

        return $image ;
    }

    /**
     * The bytes of a JPEG whose EXIF block carries an orientation, as a camera writes it.
     *
     * Imagick keeps the orientation of a JPEG only in an EXIF block it does not write itself : the block
     * — one entry, the orientation — is put after the start marker of the encoded image.
     *
     * @param int $orientation
     * @param int $width
     * @param int $height
     *
     * @return string
     *
     * @throws ImagickDrawException
     * @throws ImagickException
     */
    private static function orientedJpeg( int $orientation , int $width = 40 , int $height = 20 ) :string
    {
        $image = self::cornerImage( $width , $height ) ;
        $image->setImageFormat( ImageFormat::JPEG ) ;

        $payload = buildExifProfile( [ ExifEntry::numbers( ExifTag::ORIENTATION , ExifType::SHORT , [ $orientation ] ) ] ) ;

        return "\xFF\xD8" . "\xFF\xE1" . pack( 'n' , strlen( $payload ) + 2 ) . $payload . substr( $image->getImageBlob() , 2 ) ;
    }

    /**
     * A JPEG photo carrying an EXIF block and, when given, an IPTC block — as a camera, then a photo software, write them.
     *
     * @param string|null $exif
     * @param string|null $iptc
     *
     * @return Imagick
     *
     * @throws ImagickDrawException
     * @throws ImagickException
     */
    private static function photoJpeg( ?string $exif , ?string $iptc = null ) :Imagick
    {
        $image = self::cornerImage() ;
        $image->setImageFormat( ImageFormat::JPEG ) ;

        $jpeg = $image->getImageBlob() ;

        if ( $exif !== null )
        {
            $jpeg = "\xFF\xD8" . "\xFF\xE1" . pack( 'n' , strlen( $exif ) + 2 ) . $exif . substr( $jpeg , 2 ) ;
        }

        if ( $iptc !== null )
        {
            $file = tempnam( sys_get_temp_dir() , 'iptc' ) ;
            file_put_contents( $file , $jpeg ) ;

            $jpeg = (string) iptcembed( $iptc , $file ) ;
            unlink( $file ) ;
        }

        $photo = new Imagick() ;
        $photo->readImageBlob( $jpeg ) ;

        return $photo ;
    }

    /**
     * Whether the pixel at the given place is red.
     *
     * @param Imagick $image
     * @param int $x
     * @param int $y
     *
     * @return bool
     *
     * @throws ImagickException
     * @throws ImagickPixelException
     */
    private static function isRed( Imagick $image , int $x , int $y ) :bool
    {
        $color = $image->getImagePixelColor( $x , $y )->getColor() ;

        return $color[ 'r' ] > 200 && $color[ 'g' ] < 60 && $color[ 'b' ] < 60 ;
    }

    /**
     * A small but valid RGB color profile (ICC v2, matrix and curves) : enough for Imagick to accept it.
     */
    private static function colorProfile() :string
    {
        $fixed = static fn( float $value ) :string => pack( 'N' , (int) round( $value * 65536 ) & 0xFFFFFFFF ) ;
        $xyz   = static fn( float $x , float $y , float $z ) :string => 'XYZ ' . "\0\0\0\0" . $fixed( $x ) . $fixed( $y ) . $fixed( $z ) ;
        $curve = 'curv' . "\0\0\0\0" . pack( 'N' , 1 ) . pack( 'n' , 0x0233 ) . "\0\0" ;

        $tags =
        [
            'desc' => 'desc' . "\0\0\0\0" . pack( 'N' , 5 ) . "test\0" . str_repeat( "\0" , 78 ) ,
            'wtpt' => $xyz( 0.9642 , 1.0    , 0.8249 ) ,
            'rXYZ' => $xyz( 0.4361 , 0.2225 , 0.0139 ) ,
            'gXYZ' => $xyz( 0.3851 , 0.7169 , 0.0971 ) ,
            'bXYZ' => $xyz( 0.1431 , 0.0606 , 0.7141 ) ,
            'rTRC' => $curve ,
            'gTRC' => $curve ,
            'bTRC' => $curve ,
            'cprt' => 'text' . "\0\0\0\0" . "none\0\0\0\0" ,
        ] ;

        $offset = 128 + 4 + 12 * count( $tags ) ;
        $table  = pack( 'N' , count( $tags ) ) ;
        $data   = '' ;

        foreach( $tags as $signature => $bytes )
        {
            $bytes  = str_pad( $bytes , (int) ( ceil( strlen( $bytes ) / 4 ) * 4 ) , "\0" ) ;
            $table .= $signature . pack( 'N' , $offset + strlen( $data ) ) . pack( 'N' , strlen( $bytes ) ) ;
            $data  .= $bytes ;
        }

        $header = pack( 'N' , 128 + strlen( $table ) + strlen( $data ) ) . 'none' . pack( 'N' , 0x02100000 )
                . 'mntr' . 'RGB ' . 'XYZ ' . str_repeat( "\0" , 12 ) . 'acsp' . str_repeat( "\0" , 28 )
                . $fixed( 0.9642 ) . $fixed( 1.0 ) . $fixed( 0.8249 ) . str_repeat( "\0" , 48 ) ;

        return $header . $table . $data ;
    }
}
