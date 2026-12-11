<?php

namespace tests\oihana\files\toml;

use Devium\Toml\Toml;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function oihana\files\toml\removeTomlValue;

#[CoversFunction('oihana\files\toml\removeTomlValue')]
final class RemoveTomlValueTest extends TestCase
{
    /**
     * The same key in several tables, a value over several lines, and a line of an array that
     * begins with `[` — the shapes a removal must not be fooled by.
     */
    private const string CONFIG = <<<'TOML'
        name = "root"

        [server]
        domain  = "example.com"
        aliases = [
            "example.org" ,   # the old domain
            "www.example.org" ,
        ]
        php     = "8.5"

        [client]
        aliases = [ "client.example.net" ]
        matrix  = [
            [ 1 , 2 ] ,
            [ 3 , 4 ] ,
        ]
        port    = 8080

        [mysql]
        host = "127.0.0.1"
        TOML ;

    public function testRemovesAValueWrittenOverSeveralLines() :void
    {
        $result = removeTomlValue( self::CONFIG , 'server' , 'aliases' ) ;

        $this->assertStringNotContainsString( 'example.org' , $result ) ;
        $this->assertStringContainsString( "domain  = \"example.com\"\nphp     = \"8.5\"" , $result ) ;
        $this->assertSame( [ 'domain' => 'example.com' , 'php' => '8.5' ] , Toml::decode( $result , true )[ 'server' ] ) ;
    }

    public function testRemovesTheKeyOfTheTargetSectionOnly() :void
    {
        $result = removeTomlValue( self::CONFIG , 'client' , 'aliases' ) ;

        $this->assertStringContainsString( '"www.example.org" ,' , $result , 'The key of another table was removed.' ) ;
        $this->assertStringNotContainsString( 'client.example.net' , $result ) ;
    }

    /**
     * The lines of a value of another key, which begin with `[`, are not table headers.
     */
    public function testALineOfAnArrayIsNotATableHeader() :void
    {
        $result = removeTomlValue( self::CONFIG , 'client' , 'port' ) ;

        $this->assertStringNotContainsString( 'port' , $result ) ;
        $this->assertSame( [ [ 1 , 2 ] , [ 3 , 4 ] ] , Toml::decode( $result , true )[ 'client' ][ 'matrix' ] ) ;
    }

    /**
     * A line inside another key's value that reads exactly as a header — in a multi-line string,
     * or the last element of an array — does not change the table the key is looked for in.
     */
    public function testALineThatReadsAsAHeaderInsideAValueIsNotOne() :void
    {
        $config = "[server]\nnote = '''\n[client]\n'''\nlist = [\n[ \"a\" ]\n]\nport = 1\n\n[client]\nport = 2\n" ;

        $this->assertSame( "[server]\nnote = '''\n[client]\n'''\nlist = [\n[ \"a\" ]\n]\n\n[client]\nport = 2\n" , removeTomlValue( $config , 'server' , 'port' ) ) ;
    }

    public function testRemovesAnArrayOfArrays() :void
    {
        $result = removeTomlValue( self::CONFIG , 'client' , 'matrix' ) ;

        $this->assertSame( [ 'aliases' => [ 'client.example.net' ] , 'port' => 8080 ] , Toml::decode( $result , true )[ 'client' ] ) ;
    }

    public function testTargetsTheRootTableWhenTheSectionIsNull() :void
    {
        $result = removeTomlValue( self::CONFIG , null , 'name' ) ;

        $this->assertStringStartsWith( "\n[server]" , $result ) ;
    }

    public function testTheSectionNameIgnoresCase() :void
    {
        $this->assertStringNotContainsString( '8080' , removeTomlValue( self::CONFIG , 'CLIENT' , 'port' ) ) ;
    }

    public function testAMissingKeyOrTableLeavesTheDocumentAsItIs() :void
    {
        $this->assertSame( self::CONFIG , removeTomlValue( self::CONFIG , 'server' , 'redirect' ) ) ;
        $this->assertSame( self::CONFIG , removeTomlValue( self::CONFIG , 'smtp' , 'host' ) ) ;
        $this->assertSame( self::CONFIG , removeTomlValue( self::CONFIG , null , 'domain' ) , 'A key of a table was taken for a root key.' ) ;
    }

    /**
     * A key whose name begins another's is not that one.
     */
    public function testAKeyIsMatchedWhole() :void
    {
        $config = "[server]\nphp_version = \"8.4\"\nphp = \"8.5\"\n" ;

        $this->assertSame( "[server]\nphp_version = \"8.4\"\n" , removeTomlValue( $config , 'server' , 'php' ) ) ;
    }

    /**
     * Brackets, braces and `#` inside a string do not end the value, nor make it go on.
     *
     * @return array<string, array{string}>
     */
    public static function valueProvider() :array
    {
        return
        [
            'a string with a bracket'     => [ 'key = "a ] b"' ] ,
            'a string with a hash'        => [ 'key = "a # [ b"' ] ,
            'an escaped quote'            => [ 'key = "a \" ["' ] ,
            'a literal string'            => [ "key = 'C:\\path [x'" ] ,
            'an array of strings'         => [ "key = [\n    \"] not the end\" ,\n    '[' ,\n]" ] ,
            'an inline table'             => [ 'key = { a = 1 , b = [ 2 , 3 ] }' ] ,
            'a multi-line basic string'   => [ "key = \"\"\"\nline ]\n\\\"\"\" still in\n\"\"\"" ] ,
            'a multi-line literal string' => [ "key = '''\n[not a table]\n'''" ] ,
            'a number with a comment'     => [ 'key = 42 # [' ] ,
            'a boolean'                   => [ 'key = true' ] ,
        ] ;
    }

    #[DataProvider('valueProvider')]
    public function testRemovesTheWholeValue( string $value ) :void
    {
        $config = "[server]\nbefore = 1\n" . $value . "\nafter = 2\n\n[other]\nkept = 3\n" ;

        $result = removeTomlValue( $config , 'server' , 'key' ) ;

        $this->assertSame( "[server]\nbefore = 1\nafter = 2\n\n[other]\nkept = 3\n" , $result ) ;
        $this->assertSame( [ 'server' => [ 'before' => 1 , 'after' => 2 ] , 'other' => [ 'kept' => 3 ] ] , Toml::decode( $result , true ) ) ;
    }

    public function testKeepsTheCommentAboveTheKey() :void
    {
        $config = "[server]\n# Other domains.\naliases = [ \"a.org\" ]\nphp = \"8.5\"\n" ;

        $this->assertSame( "[server]\n# Other domains.\nphp = \"8.5\"\n" , removeTomlValue( $config , 'server' , 'aliases' ) ) ;
    }

    public function testKeepsWindowsLineEndings() :void
    {
        $config = "[server]\r\naliases = [\r\n  \"a.org\" ,\r\n]\r\nphp = \"8.5\"\r\n" ;

        $this->assertSame( "[server]\r\nphp = \"8.5\"\r\n" , removeTomlValue( $config , 'server' , 'aliases' ) ) ;
    }

    /**
     * An array of tables is a table header too: a key after it belongs to it.
     */
    public function testAnArrayOfTablesIsAHeader() :void
    {
        $config = "[server]\nport = 1\n\n[[servers]]\nport = 2\n" ;

        $this->assertSame( "[server]\n\n[[servers]]\nport = 2\n" , removeTomlValue( $config , 'server' , 'port' ) ) ;
        $this->assertSame( "[server]\nport = 1\n\n[[servers]]\n" , removeTomlValue( $config , 'servers' , 'port' ) ) ;
    }
}
