<?php

namespace tests\oihana\files\images ;

use Imagick ;

use oihana\files\exceptions\FileException ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\deleteDirectory ;
use function oihana\files\images\getImageDimensions ;

/**
 * The dimensions of an image, read without decoding it, and given upright.
 */
#[CoversFunction( 'oihana\files\images\getImageDimensions' )]
final class GetImageDimensionsTest extends TestCase
{
    use ImageFixturesTrait ;

    private string $directory ;

    protected function setUp() :void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oihana-image-dimensions-' . bin2hex( random_bytes( 4 ) ) ;
        mkdir( $this->directory ) ;
    }

    protected function tearDown() :void
    {
        if( is_dir( $this->directory ) )
        {
            deleteDirectory( $this->directory ) ;
        }
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: int}>
     */
    public static function orientations() :array
    {
        return
        [
            'upright'                => [ Imagick::ORIENTATION_TOPLEFT     , 40 , 20 ] ,
            'mirrored'               => [ Imagick::ORIENTATION_TOPRIGHT    , 40 , 20 ] ,
            'upside down'            => [ Imagick::ORIENTATION_BOTTOMRIGHT , 40 , 20 ] ,
            'mirrored upside down'   => [ Imagick::ORIENTATION_BOTTOMLEFT  , 40 , 20 ] ,
            'mirrored, on its left'  => [ Imagick::ORIENTATION_LEFTTOP     , 20 , 40 ] ,
            'on its left'            => [ Imagick::ORIENTATION_RIGHTTOP    , 20 , 40 ] ,
            'mirrored, on its right' => [ Imagick::ORIENTATION_RIGHTBOTTOM , 20 , 40 ] ,
            'on its right'           => [ Imagick::ORIENTATION_LEFTBOTTOM  , 20 , 40 ] ,
        ] ;
    }

    public function testThePngGivesItsDimensions() :void
    {
        $file = $this->directory . '/landscape.png' ;
        self::cornerImage( 40 , 20 )->writeImage( $file ) ;

        $this->assertSame( [ 40 , 20 ] , getImageDimensions( $file ) ) ;
    }

    #[DataProvider( 'orientations' )]
    public function testAPhotoGivesItsDimensionsUpright( int $orientation , int $width , int $height ) :void
    {
        $file = $this->directory . '/photo.jpg' ;
        file_put_contents( $file , self::orientedJpeg( $orientation , 40 , 20 ) ) ;

        $this->assertSame( [ $width , $height ] , getImageDimensions( $file ) ) ;
    }

    public function testAFileThatIsNotAnImageGivesNull() :void
    {
        $file = $this->directory . '/notes.txt' ;
        file_put_contents( $file , 'not an image' ) ;

        $this->assertNull( getImageDimensions( $file ) ) ;
    }

    public function testAMissingFileThrows() :void
    {
        $this->expectException( FileException::class ) ;

        getImageDimensions( $this->directory . '/missing.png' ) ;
    }
}
