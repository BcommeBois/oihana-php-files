<?php

namespace tests\oihana\files\images ;

use Imagick ;
use ImagickPixel ;

use oihana\files\enums\ImageColor ;
use oihana\files\enums\ImageFormat ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\imageHasAlpha ;

/**
 * The transparency of an image : a pixel that is not fully opaque, not merely an alpha channel.
 */
#[CoversFunction( 'oihana\files\images\imageHasAlpha' )]
final class ImageHasAlphaTest extends TestCase
{
    private static function image( string $color , string $format = ImageFormat::PNG ) :Imagick
    {
        $image = new Imagick() ;
        $image->newImage( 10 , 10 , new ImagickPixel( $color ) ) ;
        $image->setImageFormat( $format ) ;

        return $image ;
    }

    public function testATransparentImageHasAlpha() :void
    {
        $this->assertTrue( imageHasAlpha( self::image( ImageColor::TRANSPARENT ) ) ) ;
        $this->assertTrue( imageHasAlpha( self::image( 'rgba(255,0,0,0.5)' ) ) ) ;
    }

    public function testAnOpaqueAlphaChannelIsNoTransparency() :void
    {
        $image = self::image( ImageColor::WHITE ) ;
        $image->setImageAlphaChannel( Imagick::ALPHACHANNEL_SET ) ;

        $this->assertTrue( $image->getImageAlphaChannel() ) ;
        $this->assertFalse( imageHasAlpha( $image ) ) ;
    }

    public function testAJpegHasNoAlpha() :void
    {
        $image = new Imagick() ;
        $image->readImageBlob( self::image( ImageColor::WHITE , ImageFormat::JPEG )->getImageBlob() ) ;

        $this->assertFalse( imageHasAlpha( $image ) ) ;
    }
}
