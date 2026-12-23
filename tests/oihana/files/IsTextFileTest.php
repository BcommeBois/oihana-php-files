<?php

namespace tests\oihana\files ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\isTextFile ;

/**
 * Whether the content of a file is text, whatever its format.
 */
#[CoversFunction( 'oihana\files\isTextFile' )]
final class IsTextFileTest extends TestCase
{
    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'is_text_file_' ) ;
    }

    protected function tearDown() :void
    {
        unlink( $this->file ) ;
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function contents() :array
    {
        return
        [
            'ASCII'                     => [ "Just some text.\n"                                                   , true  ] ,
            'UTF-8'                     => [ "Une façade à côté.\n"                                                , true  ] ,
            'UTF-8, with its mark'      => [ "\xEF\xBB\xBFname;city\n"                                             , true  ] ,
            'UTF-16, with its mark'     => [ "\xFF\xFE" . mb_convert_encoding( "name;city\n" , 'UTF-16LE' , 'UTF-8' ) , true  ] ,
            'Latin-1'                   => [ "Une fa\xE7ade.\n"                                                    , true  ] ,
            'Windows-1252'              => [ "\x93Une fa\xE7ade\x94\n"                                             , true  ] ,
            'a Markdown with a script'  => [ "# Notes\n\n```js\nimport a from 'b' ;\nexport default a ;\n```\n"     , true  ] ,
            'a page'                    => [ "<!DOCTYPE html>\n<html><body></body></html>\n"                       , true  ] ,
            'a RTF'                     => [ "{\\rtf1\\ansi Hello}\n"                                              , true  ] ,
            'a drawing'                 => [ "<svg xmlns=\"http://www.w3.org/2000/svg\"></svg>\n"                  , true  ] ,
            'an image'                  => [ "\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR"                               , false ] ,
            'a text that holds a zero'  => [ "# Notes\n\x00\x01\x02\n"                                             , false ] ,
            'nothing'                   => [ ''                                                                    , false ] ,
        ] ;
    }

    #[DataProvider( 'contents' )]
    public function testTellsAText( string $content , bool $expected ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertSame( $expected , isTextFile( $this->file ) ) ;
    }

    public function testReadsTheStartOfTheFileOnly() :void
    {
        file_put_contents( $this->file , str_repeat( 'a' , 1024 ) . "\x00" ) ;

        $this->assertFalse( isTextFile( $this->file ) , 'a zero at the start of the file' ) ;

        file_put_contents( $this->file , str_repeat( 'a' , 4194304 ) . "\x00" ) ;

        $this->assertTrue( isTextFile( $this->file ) , 'a zero further on is not seen' ) ;
    }

    public function testAPathThatIsNotAFileIsNotAText() :void
    {
        $this->assertFalse( isTextFile( $this->file . '.missing' ) ) ;
        $this->assertFalse( isTextFile( sys_get_temp_dir() ) ) ;
        $this->assertFalse( isTextFile( '' ) ) ;
    }
}
