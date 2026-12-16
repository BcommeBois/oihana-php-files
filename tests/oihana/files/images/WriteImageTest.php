<?php

namespace tests\oihana\files\images ;

use Imagick ;
use ImagickException ;
use InvalidArgumentException ;

use oihana\files\enums\ImageFormat ;
use oihana\files\enums\ImageProfile ;
use oihana\files\enums\WriteImageOption ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\deleteDirectory ;
use function oihana\files\images\writeImage ;

/**
 * An image written to a file : WebP by default, without its hidden data unless asked, never half
 * written, the image given left untouched.
 */
#[CoversFunction( 'oihana\files\images\writeImage' )]
final class WriteImageTest extends TestCase
{
    use ImageFixturesTrait ;

    private string $directory ;

    protected function setUp() :void
    {
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'oihana-write-image-' . bin2hex( random_bytes( 4 ) ) ;
    }

    protected function tearDown() :void
    {
        if( is_dir( $this->directory ) )
        {
            deleteDirectory( $this->directory ) ;
        }
    }

    public function testAWebpIsWrittenByDefault() :void
    {
        $file = $this->directory . '/photo.webp' ;

        $this->assertSame( $file , writeImage( self::photo() , $file ) ) ;

        $written = new Imagick( $file ) ;

        $this->assertSame( 'WEBP' , $written->getImageFormat() ) ;
        $this->assertSame( 40 , $written->getImageWidth()  ) ;
        $this->assertSame( 20 , $written->getImageHeight() ) ;
    }

    public function testTheHiddenDataAreRemovedByDefaultAndTheColorProfileKept() :void
    {
        $file = writeImage( self::photo() , $this->directory . '/photo.webp' ) ;

        $this->assertSame( [ ImageProfile::ICC ] , self::profileNames( new Imagick( $file ) ) ) ;
    }

    public function testTheHiddenDataAreKeptWhenAsked() :void
    {
        $file = writeImage( self::photo() , $this->directory . '/photo.webp' , [ WriteImageOption::STRIP => false ] ) ;

        $this->assertContains( ImageProfile::XMP , self::profileNames( new Imagick( $file ) ) ) ;
    }

    public function testTheColorProfileGoesTooWhenAsked() :void
    {
        $file = writeImage( self::photo() , $this->directory . '/photo.webp' , [ WriteImageOption::KEEP_COLOR_PROFILE => false ] ) ;

        $this->assertSame( [] , self::profileNames( new Imagick( $file ) ) ) ;
    }

    public function testTheImageGivenIsLeftUntouched() :void
    {
        $image = self::photo() ;

        writeImage( $image , $this->directory . '/photo.webp' ) ;

        $this->assertSame( [ ImageProfile::ICC , ImageProfile::XMP ] , self::profileNames( $image ) ) ;
        $this->assertSame( 'PNG' , $image->getImageFormat() ) ;
    }

    public function testAnotherFormatAndQuality() :void
    {
        $image = self::cornerImage( 400 , 300 ) ;

        $high = writeImage( $image , $this->directory . '/high.jpg' , [ WriteImageOption::FORMAT => 'JPG' , WriteImageOption::QUALITY => 95 ] ) ;
        $low  = writeImage( $image , $this->directory . '/low.jpg'  , [ WriteImageOption::FORMAT => ImageFormat::JPG , WriteImageOption::QUALITY => 10 ] ) ;

        $this->assertSame( 'JPEG' , new Imagick( $high )->getImageFormat() ) ;
        $this->assertSame( 95 , new Imagick( $high )->getImageCompressionQuality() ) ;
        $this->assertSame( 10 , new Imagick( $low  )->getImageCompressionQuality() ) ;
    }

    public function testTheDirectoryIsCreatedAndThePermissionsSet() :void
    {
        $file = writeImage( self::cornerImage() , $this->directory . '/a/b/photo.webp' , [ WriteImageOption::PERMISSIONS => 0600 ] ) ;

        $this->assertFileExists( $file ) ;
        $this->assertSame( 0600 , fileperms( $file ) & 0777 ) ;
    }

    public function testAnUnknownFormatWritesNothing() :void
    {
        $file = $this->directory . '/photo.nope' ;

        try
        {
            writeImage( self::cornerImage() , $file , [ WriteImageOption::FORMAT => 'nope' ] ) ;
            $this->fail( 'An unknown format must be refused.' ) ;
        }
        catch( ImagickException )
        {
            $this->assertFileDoesNotExist( $file ) ;
        }
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function badOptions() :array
    {
        return
        [
            'an empty format'        => [ [ WriteImageOption::FORMAT  => ' '   ] ] ,
            'a format not a string'  => [ [ WriteImageOption::FORMAT  => 42    ] ] ,
            'a zero quality'         => [ [ WriteImageOption::QUALITY => 0     ] ] ,
            'a quality above 100'    => [ [ WriteImageOption::QUALITY => 101   ] ] ,
            'a quality as text'      => [ [ WriteImageOption::QUALITY => '80'  ] ] ,
        ] ;
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider( 'badOptions' )]
    public function testABadOptionIsRefusedAndWritesNothing( array $options ) :void
    {
        $file = $this->directory . '/photo.webp' ;

        $this->expectException( InvalidArgumentException::class ) ;

        try
        {
            writeImage( self::cornerImage() , $file , $options ) ;
        }
        finally
        {
            $this->assertFileDoesNotExist( $file ) ;
        }
    }
}
