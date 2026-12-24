<?php

namespace tests\oihana\files\tracks ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\tracks\readEbmlNumber ;

/**
 * The names and the lengths a WebM writes.
 */
#[CoversFunction( 'oihana\files\tracks\readEbmlNumber' )]
final class ReadEbmlNumberTest extends TestCase
{
    use TrackFixturesTrait ;

    /**
     * @return array<string, array{0: string, 1: int|null, 2: int|null}>
     */
    public static function numbers() :array
    {
        return
        [
            'one byte'                    => [ "\x82"                             , 2         , 0x82       ] ,
            'one byte, zero'              => [ "\x80"                             , 0         , 0x80       ] ,
            'two bytes'                   => [ "\x40\x02"                         , 2         , 0x4002     ] ,
            'four bytes'                  => [ "\x1A\x45\xDF\xA3"                 , 0xA45DFA3 , 0x1A45DFA3 ] ,
            'eight bytes'                 => [ "\x01\x00\x00\x00\x00\x00\x01\x00" , 256       , ( 1 << 56 ) | 256 ] ,
            'not known, one byte'         => [ "\xFF"                             , -1        , 0xFF       ] ,
            'not known, eight bytes'      => [ "\x01" . str_repeat( "\xFF" , 7 )  , -1        , ( 1 << 57 ) - 1 ] ,
            'cut'                         => [ "\x1A\x45"                         , null      , null       ] ,
            'more than eight bytes'       => [ "\x00\x01"                         , null      , null       ] ,
            'nothing'                     => [ ''                                 , null      , null       ] ,
        ] ;
    }

    #[DataProvider( 'numbers' )]
    public function testReadsALengthAndAName( string $bytes , ?int $length , ?int $name ) :void
    {
        $this->assertSame( $length , readEbmlNumber( self::stream( $bytes ) ) ) ;
        $this->assertSame( $name   , readEbmlNumber( self::stream( $bytes ) , name : true ) ) ;
    }

    public function testThePositionMovesAfterTheNumber() :void
    {
        $stream = self::stream( "\x40\x02\x83" ) ;

        $this->assertSame( 2 , readEbmlNumber( $stream ) ) ;
        $this->assertSame( 2 , ftell( $stream ) ) ;
        $this->assertSame( 3 , readEbmlNumber( $stream ) ) ;
    }
}
