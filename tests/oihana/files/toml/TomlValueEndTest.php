<?php

namespace tests\oihana\files\toml;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function oihana\files\toml\tomlValueEnd;

#[CoversFunction('oihana\files\toml\tomlValueEnd')]
final class TomlValueEndTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, int}>
     */
    public static function valueProvider() :array
    {
        return
        [
            'one line'                        => [ [ 'key = "a"' , 'next = 1' ] , 0 ] ,
            'an array over three lines'       => [ [ 'key = [' , '  "a" ,' , ']' , 'next = 1' ] , 2 ] ,
            'nested arrays'                   => [ [ 'key = [' , '  [ 1 ] ,' , '  [ 2 ] ,' , ']' ] , 3 ] ,
            'a bracket in a string'           => [ [ 'key = [ "]" ,' , '  "b" ]' , 'next = 1' ] , 1 ] ,
            'a bracket in a comment'          => [ [ 'key = [ # ]' , '  "b" ]' ] , 1 ] ,
            'an escaped quote'                => [ [ 'key = [ "a\\" ]" ,' , ']' ] , 1 ] ,
            'a literal backslash'             => [ [ "key = [ 'a\\' ," , ']' ] , 1 ] ,
            'a multi-line basic string'       => [ [ 'key = """' , 'a ]' , '"""' , 'next = 1' ] , 2 ] ,
            'a multi-line literal string'     => [ [ "key = '''" , '[x]' , "'''" ] , 2 ] ,
            'a multi-line string on one line' => [ [ 'key = """a"""' , 'next = 1' ] , 0 ] ,
            'a quote left open'               => [ [ 'key = "a' , 'next = 1' ] , 0 ] ,
            'never closed'                    => [ [ 'key = [' , '  "a" ,' ] , 1 ] ,
        ] ;
    }

    /**
     * @param list<string> $lines
     */
    #[DataProvider('valueProvider')]
    public function testFindsTheLastLineOfTheValue( array $lines , int $expected ) :void
    {
        $this->assertSame( $expected , tomlValueEnd( $lines , 0 , 5 ) ) ;
    }

    /**
     * From the offset: what comes before it on the first line is not read.
     */
    public function testReadsFromTheOffset() :void
    {
        $this->assertSame( 0 , tomlValueEnd( [ 'k[ = 1' , 'next = 1' ] , 0 , 4 ) ) ;
    }

    public function testStartsAtTheGivenLine() :void
    {
        $this->assertSame( 3 , tomlValueEnd( [ 'a = 1' , 'key = [' , '  1 ,' , ']' ] , 1 , 5 ) ) ;
    }
}
