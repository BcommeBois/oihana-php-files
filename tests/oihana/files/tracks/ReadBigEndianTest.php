<?php

namespace tests\oihana\files\tracks ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\tracks\readBigEndian ;

/**
 * A whole number written with its highest byte first.
 */
#[CoversFunction( 'oihana\files\tracks\readBigEndian' )]
final class ReadBigEndianTest extends TestCase
{
    public function testReadsTheHighestByteFirst() :void
    {
        $this->assertSame( 1          , readBigEndian( "\x01"                         ) ) ;
        $this->assertSame( 256        , readBigEndian( "\x01\x00"                     ) ) ;
        $this->assertSame( 0xFFFFFFFF , readBigEndian( "\xFF\xFF\xFF\xFF"             ) ) ;
        $this->assertSame( 1 << 32    , readBigEndian( "\x00\x00\x00\x01\x00\x00\x00\x00" ) ) ;
    }

    public function testNothingIsZero() :void
    {
        $this->assertSame( 0 , readBigEndian( '' ) ) ;
    }

    public function testANumberTooLargeComesOutNegative() :void
    {
        $this->assertSame( -1 , readBigEndian( str_repeat( "\xFF" , 8 ) ) ) ;
    }
}
