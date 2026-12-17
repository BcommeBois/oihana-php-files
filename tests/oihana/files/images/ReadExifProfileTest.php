<?php

namespace tests\oihana\files\images ;

use oihana\files\enums\ExifDirectory ;
use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;
use oihana\files\images\ExifEntry ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\buildExifProfile ;
use function oihana\files\images\readExifProfile ;

/**
 * The entries of an EXIF block read byte by byte : the three directories, every type, both byte orders, and what a
 * damaged block still gives.
 */
#[CoversFunction( 'oihana\files\images\readExifProfile' )]
final class ReadExifProfileTest extends TestCase
{
    /**
     * @return array<string, array{0: bool}>
     */
    public static function byteOrders() :array
    {
        return [ 'big endian (MM)' => [ false ] , 'little endian (II)' => [ true ] ] ;
    }

    #[DataProvider( 'byteOrders' )]
    public function testTheThreeDirectoriesAreRead( bool $little ) :void
    {
        $block = buildExifProfile
        (
            [ ExifEntry::text( ExifTag::MAKE , 'Fictive' ) , ExifEntry::numbers( ExifTag::ORIENTATION , ExifType::SHORT , [ 6 ] ) ] ,
            [ ExifEntry::text( ExifTag::DATE_TIME_ORIGINAL , '2026:05:14 10:32:07' ) ] ,
            [ ExifEntry::text( ExifTag::GPS_LATITUDE_REF , 'N' ) , ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] ) ] ,
            $little
        ) ;

        $exif = readExifProfile( $block ) ;

        $this->assertSame( 'Fictive' , $exif[ ExifDirectory::MAIN ][ ExifTag::MAKE ] ) ;
        $this->assertSame( 6 , $exif[ ExifDirectory::MAIN ][ ExifTag::ORIENTATION ] ) ;
        $this->assertSame( '2026:05:14 10:32:07' , $exif[ ExifDirectory::EXIF ][ ExifTag::DATE_TIME_ORIGINAL ] ) ;
        $this->assertSame( 'N' , $exif[ ExifDirectory::GPS ][ ExifTag::GPS_LATITUDE_REF ] ) ;
        $this->assertSame( [ 43.0 , 36.0 , 16.92 ] , $exif[ ExifDirectory::GPS ][ ExifTag::GPS_LATITUDE ] ) ;
    }

    public function testTheHeaderOfTheBlockIsOptional() :void
    {
        $block = buildExifProfile( [ ExifEntry::text( ExifTag::MODEL , 'Model One' ) ] ) ;
        $tiff  = substr( $block , 6 ) ;

        $this->assertStringStartsWith( "Exif\0\0" , $block ) ;
        $this->assertSame( readExifProfile( $block ) , readExifProfile( $tiff ) ) ;
        $this->assertSame( 'Model One' , readExifProfile( $tiff )[ ExifDirectory::MAIN ][ ExifTag::MODEL ] ) ;
    }

    public function testEveryTypeComesAsItAsks() :void
    {
        $exif = readExifProfile( buildExifProfile
        ([
            ExifEntry::numbers( 0x0100 , ExifType::BYTE  , [ 1 ] ) ,
            ExifEntry::numbers( 0x0101 , ExifType::BYTE  , [ 1 , 2 , 3 , 4 , 5 ] ) ,
            ExifEntry::numbers( 0x0102 , ExifType::LONG  , [ 70000 ] ) ,
            ExifEntry::numbers( 0x0103 , ExifType::SLONG , [ -5 ] ) ,
            ExifEntry::fractions( 0x0104 , [ [ -1 , 2 ] ] , signed : true ) ,
            new ExifEntry( 0x0106 , ExifType::UNDEFINED , '0230' ) ,
        ]) )[ ExifDirectory::MAIN ] ;

        $this->assertSame( 1 , $exif[ 0x0100 ] , 'one byte, read as a number — not as a dot' ) ;
        $this->assertSame( [ 1 , 2 , 3 , 4 , 5 ] , $exif[ 0x0101 ] ) ;
        $this->assertSame( 70000 , $exif[ 0x0102 ] ) ;
        $this->assertSame( -5 , $exif[ 0x0103 ] ) ;
        $this->assertSame( -0.5 , $exif[ 0x0104 ] ) ;
        $this->assertSame( '0230' , $exif[ 0x0106 ] ) ;
    }

    public function testAZeroDenominatorGivesNull() :void
    {
        $block = buildExifProfile( [ ExifEntry::fractions( 0x0105 , [ [ 3 , 1 ] ] ) ] ) ;
        $block = substr( $block , 0 , -4 ) . "\0\0\0\0" ; // a faulty camera : the denominator, written last, is zero

        $this->assertNull( readExifProfile( $block )[ ExifDirectory::MAIN ][ 0x0105 ] ) ;
    }

    public function testATextKeepsItsBytes() :void
    {
        $exif = readExifProfile( buildExifProfile( [ ExifEntry::text( ExifTag::COPYRIGHT , '© Example' ) ] ) ) ;

        $this->assertSame( '© Example' , $exif[ ExifDirectory::MAIN ][ ExifTag::COPYRIGHT ] ) ;
    }

    public function testWhatIsNotAnExifBlockGivesNothing() :void
    {
        $this->assertSame( [] , readExifProfile( '' ) ) ;
        $this->assertSame( [] , readExifProfile( 'not an exif block' ) ) ;
        $this->assertSame( [] , readExifProfile( 'MM' ) ) ;
    }

    public function testADamagedEntryIsLeftOutAndTheOthersRead() :void
    {
        $block = buildExifProfile
        ([
            ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ,
            ExifEntry::text( ExifTag::MODEL , 'Model One' ) ,
            new ExifEntry( 0x0120 , ExifType::UNDEFINED , 'abcd' ) ,
        ]) ;

        $third = 6 + 8 + 2 + 12 * 2 ;                            // the header, the TIFF header, the count, two entries
        $block = substr_replace( $block , "\0\x63" , $third + 2 , 2 ) ; // its type becomes 99, a type nobody knows
        $block = substr( $block , 0 , -4 ) ;                     // the text of the model, stored after the table, is cut

        $exif = readExifProfile( $block )[ ExifDirectory::MAIN ] ;

        $this->assertArrayNotHasKey( 0x0120 , $exif , 'an unknown type' ) ;
        $this->assertArrayNotHasKey( ExifTag::MODEL , $exif , 'a value beyond the block' ) ;
        $this->assertSame( 'Fictive' , $exif[ ExifTag::MAKE ] ) ;
    }
}
