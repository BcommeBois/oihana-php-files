<?php

namespace tests\oihana\files\images ;

use Imagick ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\Attributes\RequiresPhpExtension ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\orientImage ;

/**
 * An image turned upright as its camera meant it : the eight orientations, each checked on its
 * size and on the corner where the first stored pixel ends.
 */
#[CoversFunction( 'oihana\files\images\orientImage' )]
#[RequiresPhpExtension( 'imagick' )]
final class OrientImageTest extends TestCase
{
    use ImageFixturesTrait ;

    /**
     * The stored image is 40 × 20, its red pixel in the stored top-left corner.
     *
     * @return array<string, array{0: int<1, 8>, 1: int, 2: int, 3: int, 4: int}>
     */
    public static function orientations() :array
    {
        return
        [
            'upright'                => [ Imagick::ORIENTATION_TOPLEFT     , 40 , 20 ,  0 ,  0 ] ,
            'mirrored'               => [ Imagick::ORIENTATION_TOPRIGHT    , 40 , 20 , 39 ,  0 ] ,
            'upside down'            => [ Imagick::ORIENTATION_BOTTOMRIGHT , 40 , 20 , 39 , 19 ] ,
            'mirrored upside down'   => [ Imagick::ORIENTATION_BOTTOMLEFT  , 40 , 20 ,  0 , 19 ] ,
            'mirrored, on its left'  => [ Imagick::ORIENTATION_LEFTTOP     , 20 , 40 ,  0 ,  0 ] ,
            'on its left'            => [ Imagick::ORIENTATION_RIGHTTOP    , 20 , 40 , 19 ,  0 ] ,
            'mirrored, on its right' => [ Imagick::ORIENTATION_RIGHTBOTTOM , 20 , 40 , 19 , 39 ] ,
            'on its right'           => [ Imagick::ORIENTATION_LEFTBOTTOM  , 20 , 40 ,  0 , 39 ] ,
        ] ;
    }

    /**
     * @param int<1, 8> $orientation
     */
    #[DataProvider( 'orientations' )]
    public function testTheImageIsTurnedUpright( int $orientation , int $width , int $height , int $x , int $y ) :void
    {
        $image = self::cornerImage() ;
        $image->setImageOrientation( $orientation ) ;

        $result = orientImage( $image ) ;

        $this->assertSame( $image , $result ) ;
        $this->assertSame( $width  , $image->getImageWidth()  ) ;
        $this->assertSame( $height , $image->getImageHeight() ) ;
        $this->assertTrue( self::isRed( $image , $x , $y ) , "the red pixel is at ($x, $y)" ) ;
        $this->assertSame( Imagick::ORIENTATION_TOPLEFT , $image->getImageOrientation() ) ;
    }

    public function testAnImageWithoutOrientationIsUntouched() :void
    {
        $image = self::cornerImage() ;

        orientImage( $image ) ;

        $this->assertSame( Imagick::ORIENTATION_UNDEFINED , $image->getImageOrientation() ) ;
        $this->assertSame( 40 , $image->getImageWidth() ) ;
        $this->assertTrue( self::isRed( $image , 0 , 0 ) ) ;
    }

    public function testASecondPassTurnsNothing() :void
    {
        $image = self::cornerImage() ;
        $image->setImageOrientation( Imagick::ORIENTATION_RIGHTTOP ) ;

        orientImage( orientImage( $image ) ) ;

        $this->assertSame( 20 , $image->getImageWidth() ) ;
        $this->assertTrue( self::isRed( $image , 19 , 0 ) ) ;
    }
}
