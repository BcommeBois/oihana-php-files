<?php

namespace tests\oihana\files\storage ;

use InvalidArgumentException ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\storage\hashPath ;

/**
 * The path of a file stored by its hash : two levels of directories, the hash as its name.
 */
#[CoversFunction( 'oihana\files\storage\hashPath' )]
final class HashPathTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidHashes() :array
    {
        return
        [
            'empty'            => [ '' ] ,
            'too short'        => [ str_repeat( 'a' , 63 ) ] ,
            'too long'         => [ str_repeat( 'a' , 65 ) ] ,
            'uppercase'        => [ strtoupper( hash( 'sha256' , 'spring fair' ) ) ] ,
            'not hexadecimal'  => [ str_repeat( 'g' , 64 ) ] ,
            'a path'           => [ '../' . substr( hash( 'sha256' , 'spring fair' ) , 3 ) ] ,
            'an md5'           => [ md5( 'spring fair' ) ] ,
        ] ;
    }

    public function testTheHashIsFiledUnderItsFirstTwoPairs() :void
    {
        $hash = hash( 'sha256' , 'spring fair' ) ;

        $this->assertSame
        (
            substr( $hash , 0 , 2 ) . '/' . substr( $hash , 2 , 2 ) . '/' . $hash ,
            hashPath( $hash )
        ) ;
    }

    #[DataProvider( 'invalidHashes' )]
    public function testWhatIsNotAHashIsRefused( string $hash ) :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        hashPath( $hash ) ;
    }
}
