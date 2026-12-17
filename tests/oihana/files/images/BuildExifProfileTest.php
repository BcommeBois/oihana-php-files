<?php

namespace tests\oihana\files\images ;

use Imagick ;
use InvalidArgumentException ;

use oihana\files\enums\ExifDirectory ;
use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;
use oihana\files\enums\ImageFormat ;
use oihana\files\enums\ImageProfile ;
use oihana\files\images\ExifEntry ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\buildExifProfile ;
use function oihana\files\images\readExifProfile ;
use function oihana\files\images\readImageData ;

/**
 * An EXIF block written : read back as written in both byte orders, put in an image by Imagick, and refused when it
 * would be false.
 */
#[CoversFunction( 'oihana\files\images\buildExifProfile' )]
final class BuildExifProfileTest extends TestCase
{
    use ImageFixturesTrait ;

    /**
     * @return array<string, array{0: bool}>
     */
    public static function byteOrders() :array
    {
        return [ 'big endian (MM)' => [ false ] , 'little endian (II)' => [ true ] ] ;
    }

    #[DataProvider( 'byteOrders' )]
    public function testWhatIsWrittenIsReadBack( bool $little ) :void
    {
        $block = buildExifProfile
        (
            [
                ExifEntry::text( ExifTag::MODEL , 'Model One' ) ,
                ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ,
                ExifEntry::numbers( ExifTag::ORIENTATION , ExifType::SHORT , [ 6 ] ) ,
            ] ,
            [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ] ,
            [
                ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) ,
                ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] ) ,
                ExifEntry::numbers( ExifTag::GPS_ALTITUDE_REF , ExifType::BYTE , [ 1 ] ) ,
            ] ,
            $little
        ) ;

        $this->assertStringStartsWith( "Exif\0\0" . ( $little ? 'II' : 'MM' ) , $block ) ;

        $exif = readExifProfile( $block ) ;

        $this->assertSame( 'Fictive'   , $exif[ ExifDirectory::MAIN ][ ExifTag::MAKE ] ) ;
        $this->assertSame( 'Model One' , $exif[ ExifDirectory::MAIN ][ ExifTag::MODEL ] ) ;
        $this->assertSame( 6 , $exif[ ExifDirectory::MAIN ][ ExifTag::ORIENTATION ] ) ;
        $this->assertSame( '2026:05:14 10:32:07' , $exif[ ExifDirectory::EXIF ][ ExifTag::DATE_TIME_ORIGINAL ] ) ;
        $this->assertSame( [ 43.0 , 36.0 , 16.92 ] , $exif[ ExifDirectory::GPS ][ ExifTag::GPS_LATITUDE ] ) ;
        $this->assertSame( 1 , $exif[ ExifDirectory::GPS ][ ExifTag::GPS_ALTITUDE_REF ] ) ;
    }

    public function testTheEntriesAreWrittenInTheOrderOfTheirNumbers() :void
    {
        $exif = readExifProfile( buildExifProfile
        ([
            ExifEntry::text( ExifTag::MODEL , 'Model One' ) ,
            ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ,
        ]) ) ;

        $this->assertSame( [ ExifTag::MAKE , ExifTag::MODEL ] , array_keys( $exif[ ExifDirectory::MAIN ] ) ) ;
    }

    public function testADirectoryIsWrittenOnlyWhenGiven() :void
    {
        $exif = readExifProfile( buildExifProfile( [ ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ] ) ) ;

        $this->assertSame( [ ExifDirectory::MAIN ] , array_keys( $exif ) ) ;
        $this->assertArrayNotHasKey( ExifTag::EXIF_DIRECTORY , $exif[ ExifDirectory::MAIN ] ) ;
    }

    public function testImagickPutsTheBlockInAnImage() :void
    {
        $image = self::cornerImage() ;
        $image->setImageFormat( ImageFormat::WEBP ) ;
        $image->profileImage( ImageProfile::EXIF , buildExifProfile
        (
            [ ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ] ,
            [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ]
        ) ) ;

        $read = new Imagick() ;
        $read->readImageBlob( $image->getImageBlob() ) ;

        $this->assertSame( 'Fictive' , readImageData( $read )->make ) ;
        $this->assertSame( '2026-05-14T10:32:07' , readImageData( $read )->dateCreated ) ;
    }

    public function testTheMainDirectoryDoesNotGiveThePlacesOfTheOthers() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        buildExifProfile( [ ExifEntry::numbers( ExifTag::GPS_DIRECTORY , ExifType::LONG , [ 26 ] ) ] ) ;
    }

    public function testANumberIsGivenOnceInADirectory() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        buildExifProfile( [] , [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) , ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:15 10:32:07' ) ] ) ;
    }

    public function testABlockLargerThanAJpegSegmentIsRefused() :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        buildExifProfile( [ ExifEntry::text( ExifTag::IMAGE_DESCRIPTION , str_repeat( 'a' , 65533 ) ) ] ) ;
    }
}
