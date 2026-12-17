<?php

namespace tests\oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\ExifTag ;
use oihana\files\enums\ExifType ;
use oihana\files\images\ExifEntry ;

use PHPUnit\Framework\Attributes\CoversClass ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

/**
 * An EXIF entry : its bytes in both orders, its count, and every entry that would write a false block, refused.
 */
#[CoversClass( ExifEntry::class )]
final class ExifEntryTest extends TestCase
{
    public function testATextEndsWithItsNul() :void
    {
        $entry = ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ;

        $this->assertSame( ExifType::ASCII , $entry->type ) ;
        $this->assertSame( "Fictive\0" , $entry->bytes() ) ;
        $this->assertSame( 8 , $entry->count() ) ;
        $this->assertSame( "\0" , ExifEntry::text( ExifTag::MAKE , '' )->bytes() , 'an empty text is its NUL' ) ;
    }

    public function testBytesOfNoTypeAreWrittenAsTheyAre() :void
    {
        $entry = new ExifEntry( 0x9000 , ExifType::UNDEFINED , '0230' ) ;

        $this->assertSame( '0230' , $entry->bytes() ) ;
        $this->assertSame( 4 , $entry->count() ) ;
    }

    public function testTheNumbersFollowTheOrderOfTheBlock() :void
    {
        $this->assertSame( "\x01\x02"                 , ExifEntry::numbers( 1 , ExifType::BYTE  , [ 1 , 2 ] )->bytes() ) ;
        $this->assertSame( "\x00\x06"                 , ExifEntry::numbers( 1 , ExifType::SHORT , [ 6 ] )->bytes() ) ;
        $this->assertSame( "\x06\x00"                 , ExifEntry::numbers( 1 , ExifType::SHORT , [ 6 ] )->bytes( true ) ) ;
        $this->assertSame( "\x00\x01\x11\x70"         , ExifEntry::numbers( 1 , ExifType::LONG  , [ 70000 ] )->bytes() ) ;
        $this->assertSame( "\xFF\xFF\xFF\xFB"         , ExifEntry::numbers( 1 , ExifType::SLONG , [ -5 ] )->bytes() ) ;
        $this->assertSame( "\x00\x00\x00\x03\x00\x00\x00\x02" , ExifEntry::fractions( 1 , [ [ 3 , 2 ] ] )->bytes() ) ;
        $this->assertSame( "\xFF\xFF\xFF\xFF\x02\x00\x00\x00" , ExifEntry::fractions( 1 , [ [ -1 , 2 ] ] , signed : true )->bytes( true ) ) ;
        $this->assertSame( 3 , ExifEntry::fractions( 1 , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] )->count() ) ;
    }

    /**
     * @return array<string, array{0: callable(): ExifEntry}>
     */
    public static function falseEntries() :array
    {
        return
        [
            'a tag beyond 65535'          => [ static fn() :ExifEntry => ExifEntry::text( 0x10000 , 'x' ) ] ,
            'a negative tag'              => [ static fn() :ExifEntry => ExifEntry::text( -1 , 'x' ) ] ,
            'an unknown type'             => [ static fn() :ExifEntry => new ExifEntry( 1 , 99 , 'x' ) ] ,
            'a NUL inside a text'         => [ static fn() :ExifEntry => ExifEntry::text( 1 , "a\0b" ) ] ,
            'a text for numbers'          => [ static fn() :ExifEntry => new ExifEntry( 1 , ExifType::SHORT , '6' ) ] ,
            'numbers for a text'          => [ static fn() :ExifEntry => new ExifEntry( 1 , ExifType::ASCII , [ 6 ] ) ] ,
            'no byte'                     => [ static fn() :ExifEntry => new ExifEntry( 1 , ExifType::UNDEFINED , '' ) ] ,
            'no value'                    => [ static fn() :ExifEntry => ExifEntry::numbers( 1 , ExifType::SHORT , [] ) ] ,
            'a byte beyond 255'           => [ static fn() :ExifEntry => ExifEntry::numbers( 1 , ExifType::BYTE , [ 256 ] ) ] ,
            'a negative short'            => [ static fn() :ExifEntry => ExifEntry::numbers( 1 , ExifType::SHORT , [ -1 ] ) ] ,
            'a long beyond 32 bits'       => [ static fn() :ExifEntry => ExifEntry::numbers( 1 , ExifType::LONG , [ 0x100000000 ] ) ] ,
            'a float for an integer'      => [ static fn() :ExifEntry => new ExifEntry( 1 , ExifType::SHORT , [ 1.5 ] ) ] ,
            'a fraction type for numbers' => [ static fn() :ExifEntry => ExifEntry::numbers( 1 , ExifType::RATIONAL , [ 1 ] ) ] ,
            'a zero denominator'          => [ static fn() :ExifEntry => ExifEntry::fractions( 1 , [ [ 3 , 0 ] ] ) ] ,
            'a fraction of one number'    => [ static fn() :ExifEntry => new ExifEntry( 1 , ExifType::RATIONAL , [ [ 3 ] ] ) ] ,
            'a negative unsigned fraction'=> [ static fn() :ExifEntry => ExifEntry::fractions( 1 , [ [ -1 , 2 ] ] ) ] ,
        ] ;
    }

    /**
     * @param callable(): ExifEntry $make
     */
    #[DataProvider( 'falseEntries' )]
    public function testAnEntryThatWouldWriteAFalseBlockIsRefused( callable $make ) :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        $make() ;
    }
}
