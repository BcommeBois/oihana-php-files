<?php

namespace tests\oihana\files\images ;

use Imagick ;

use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;
use oihana\files\enums\IptcTag ;
use oihana\files\images\ExifEntry ;
use oihana\files\images\ImageData ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\buildExifProfile ;
use function oihana\files\images\buildIptcBlock ;
use function oihana\files\images\readImageData ;

/**
 * What a photo tells of itself, read from its EXIF and IPTC blocks.
 */
#[CoversFunction( 'oihana\files\images\readImageData' )]
final class ReadImageDataTest extends TestCase
{
    use ImageFixturesTrait ;

    /**
     * The EXIF block of a phone photo : the camera, the author, the orientation, the date, the position.
     *
     * @param list<ExifEntry>|null $position
     */
    private static function cameraBlock( ?array $position = null , bool $little = false ) :string
    {
        return buildExifProfile
        (
            [
                ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ,
                ExifEntry::text( ExifTag::MODEL , 'Model One' ) ,
                ExifEntry::text( ExifTag::ARTIST , 'Jane Doe' ) ,
                ExifEntry::text( ExifTag::COPYRIGHT , 'Example Ltd' ) ,
                ExifEntry::text( ExifTag::IMAGE_DESCRIPTION , 'A wall' ) ,
                ExifEntry::numbers( ExifTag::ORIENTATION , ExifType::SHORT , [ 6 ] ) ,
            ] ,
            [
                ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ,
                ExifEntry::text( ExifTag::OFFSET_TIME_ORIGINAL , '+02:00' ) ,
            ] ,
            $position ??
            [
                ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) ,
                ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] ) ,
                ExifEntry::text( ExifTag::GPS_LONGITUDE_REF , 'W' ) ,
                ExifEntry::fractions( ExifTag::GPS_LONGITUDE , [ [ 1 , 1 ] , [ 26 , 1 ] , [ 3912 , 100 ] ] ) ,
                ExifEntry::numbers( ExifTag::GPS_ALTITUDE_REF , ExifType::BYTE , [ 0 ] ) ,
                ExifEntry::fractions( ExifTag::GPS_ALTITUDE , [ [ 146 , 1 ] ] ) ,
            ] ,
            $little
        ) ;
    }

    public function testAPhoneTellsWhereWhenWithWhatAndWhom() :void
    {
        $data = readImageData( self::photoJpeg( self::cameraBlock() ) ) ;

        $this->assertTrue( $data->hasLocation() ) ;
        $this->assertEqualsWithDelta(  43.6047 , $data->latitude  , 0.000001 ) ;
        $this->assertEqualsWithDelta( -1.4442  , $data->longitude , 0.000001 ) ;
        $this->assertSame( 146.0 , $data->altitude ) ;
        $this->assertSame( '2026-05-14T10:32:07+02:00' , $data->dateCreated ) ;
        $this->assertSame( 'Fictive'     , $data->make ) ;
        $this->assertSame( 'Model One'   , $data->model ) ;
        $this->assertSame( 'Jane Doe'    , $data->author ) ;
        $this->assertSame( 'Example Ltd' , $data->copyright ) ;
        $this->assertSame( 'A wall'      , $data->caption ) ;
        $this->assertSame( [] , $data->keywords ) ;
        $this->assertSame( 6 , $data->orientation ) ;
        $this->assertTrue( $data->isTurned() ) ;
    }

    public function testThePixelsNeedNotBeDecoded() :void
    {
        $image = new Imagick() ;
        $image->pingImageBlob( self::photoJpeg( self::cameraBlock( little : true ) )->getImageBlob() ) ;

        $data = readImageData( $image ) ;

        $this->assertSame( 'Fictive' , $data->make ) ;
        $this->assertTrue( $data->hasLocation() ) ;
    }

    public function testTheIptcComesBeforeTheExif() :void
    {
        $iptc = buildIptcBlock
        ([
            IptcTag::BY_LINE          => [ 'Élise Martin' ] ,
            IptcTag::COPYRIGHT_NOTICE => [ '© Example' ] ,
            IptcTag::CAPTION          => [ 'Façade nord' ] ,
            IptcTag::KEYWORDS         => [ 'bardage' , 'mélèze' , 'bardage' , ' ' ] ,
        ]) ;

        $data = readImageData( self::photoJpeg( self::cameraBlock() , $iptc ) ) ;

        $this->assertSame( 'Élise Martin' , $data->author ) ;
        $this->assertSame( '© Example'    , $data->copyright ) ;
        $this->assertSame( 'Façade nord'  , $data->caption ) ;
        $this->assertSame( [ 'bardage' , 'mélèze' ] , $data->keywords , 'once each, never empty' ) ;
        $this->assertSame( 'Fictive' , $data->make , 'the camera stays the one of the EXIF' ) ;
    }

    public function testATextOfAnOlderSoftwareIsReadAsLatin1() :void
    {
        $data = readImageData( self::photoJpeg( null , buildIptcBlock( [ IptcTag::CODED_CHARACTER_SET => [] , IptcTag::CAPTION => [ "Fa\xE7ade" ] ] ) ) ) ;

        $this->assertSame( 'Façade' , $data->caption ) ;
    }

    public function testAPositionBelowTheSeaIsNegative() :void
    {
        $data = readImageData( self::photoJpeg( self::cameraBlock
        ([
            ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'S' ) ,
            ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 31 , 1 ] , [ 30 , 1 ] , [ 0 , 1 ] ] ) ,
            ExifEntry::text( ExifTag::GPS_LONGITUDE_REF , 'E' ) ,
            ExifEntry::fractions( ExifTag::GPS_LONGITUDE , [ [ 35 , 1 ] , [ 30 , 1 ] , [ 0 , 1 ] ] ) ,
            ExifEntry::numbers( ExifTag::GPS_ALTITUDE_REF , ExifType::BYTE , [ 1 ] ) ,
            ExifEntry::fractions( ExifTag::GPS_ALTITUDE , [ [ 430 , 1 ] ] ) ,
        ]) ) ) ;

        $this->assertSame( -31.5 , $data->latitude ) ;
        $this->assertSame( 35.5 , $data->longitude ) ;
        $this->assertSame( -430.0 , $data->altitude ) ;
    }

    public function testAHalfPositionIsNoPosition() :void
    {
        $alone = readImageData( self::photoJpeg( self::cameraBlock
        ([
            ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) ,
            ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 0 , 1 ] ] ) ,
            ExifEntry::fractions( ExifTag::GPS_ALTITUDE , [ [ 146 , 1 ] ] ) ,
        ]) ) ) ;

        $beyond = readImageData( self::photoJpeg( self::cameraBlock
        ([
            ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) ,
            ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 95 , 1 ] , [ 0 , 1 ] , [ 0 , 1 ] ] ) ,
            ExifEntry::text( ExifTag::GPS_LONGITUDE_REF , 'E' ) ,
            ExifEntry::fractions( ExifTag::GPS_LONGITUDE , [ [ 1 , 1 ] , [ 0 , 1 ] , [ 0 , 1 ] ] ) ,
        ]) ) ) ;

        foreach ( [ $alone , $beyond ] as $data )
        {
            $this->assertFalse( $data->hasLocation() ) ;
            $this->assertNull( $data->latitude ) ;
            $this->assertNull( $data->altitude , 'no altitude without a position' ) ;
        }
    }

    public function testAnImageThatTellsNothingGivesNothing() :void
    {
        $this->assertEquals( new ImageData() , readImageData( self::cornerImage() ) ) ;
        $this->assertEquals( new ImageData() , readImageData( self::photoJpeg( null ) ) ) ;
    }
}
