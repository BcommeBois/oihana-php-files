<?php

namespace tests\oihana\files\images ;

use Imagick ;
use ImagickDraw ;
use ImagickPixel ;
use InvalidArgumentException ;

use oihana\files\enums\ImageColor ;
use oihana\files\enums\ImageFit ;
use oihana\files\enums\ImageFormat ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\fitImage ;

/**
 * An image fitted into a box : made smaller whole, or cut around its center ; never larger.
 */
#[CoversFunction( 'oihana\files\images\fitImage' )]
final class FitImageTest extends TestCase
{
    use ImageFixturesTrait ;

    /**
     * A white image of 40 × 20 with a red band of 10 pixels on its left and on its right : the center is white.
     */
    private static function bandedImage() :Imagick
    {
        $image = new Imagick() ;
        $image->newImage( 40 , 20 , new ImagickPixel( ImageColor::WHITE ) ) ;
        $image->setImageFormat( ImageFormat::PNG ) ;

        $bands = new ImagickDraw() ;
        $bands->setFillColor( new ImagickPixel( ImageColor::RED ) ) ;
        $bands->rectangle( 0  , 0 , 9  , 19 ) ;
        $bands->rectangle( 30 , 0 , 39 , 19 ) ;

        $image->drawImage( $bands ) ;

        return $image ;
    }

    public function testContainMakesTheWholeImageSmaller() :void
    {
        $image = self::bandedImage() ;

        $result = fitImage( $image , 20 ) ;

        $this->assertSame( $image , $result ) ;
        $this->assertSame( [ 20 , 10 ] , [ $image->getImageWidth() , $image->getImageHeight() ] ) ;
        $this->assertTrue( self::isRed( $image , 0  , 5 ) , 'the left band is kept' ) ;
        $this->assertTrue( self::isRed( $image , 19 , 5 ) , 'the right band is kept' ) ;
    }

    public function testCoverCutsAroundTheCenter() :void
    {
        $image = self::bandedImage() ;

        fitImage( $image , 10 , 10 , ImageFit::COVER ) ;

        $this->assertSame( [ 10 , 10 ] , [ $image->getImageWidth() , $image->getImageHeight() ] ) ;
        $this->assertFalse( self::isRed( $image , 0 , 5 ) , 'the bands are cut away' ) ;
        $this->assertFalse( self::isRed( $image , 9 , 5 ) , 'the bands are cut away' ) ;
        $page = $image->getImagePage() ;

        $this->assertSame( [ 0 , 0 ] , [ $page[ 'x' ] , $page[ 'y' ] ] , 'no offset is left from the cut' ) ;
    }

    public function testCoverWithoutReductionOnlyCuts() :void
    {
        $image = self::bandedImage() ;

        fitImage( $image , 20 , 20 , ImageFit::COVER ) ;

        $this->assertSame( [ 20 , 20 ] , [ $image->getImageWidth() , $image->getImageHeight() ] ) ;
        $this->assertFalse( self::isRed( $image , 0  , 10 ) ) ;
        $this->assertFalse( self::isRed( $image , 19 , 10 ) ) ;
    }

    public function testAnImageIsNeverMadeLarger() :void
    {
        $image = self::cornerImage() ;

        fitImage( $image , 640 , 480 ) ;

        $this->assertSame( [ 40 , 20 ] , [ $image->getImageWidth() , $image->getImageHeight() ] ) ;
        $this->assertTrue( self::isRed( $image , 0 , 0 ) , 'untouched' ) ;
    }

    public function testAnUnknownFitIsRefused() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        fitImage( self::cornerImage() , 20 , 20 , 'stretch' ) ;
    }
}
