<?php

namespace tests\oihana\files\images ;

use DOMDocument ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\readSvg ;

/**
 * A SVG read as a browser reads it, and what is not one.
 */
#[CoversFunction( 'oihana\files\images\readSvg' )]
final class ReadSvgTest extends TestCase
{
    /**
     * A SVG of the least size.
     */
    private const string SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M3 3h18v18H3z"/></svg>' ;

    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'read_svg_' ) ;
    }

    protected function tearDown() :void
    {
        unlink( $this->file ) ;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function drawings() :array
    {
        return
        [
            'plain'                    => [ self::SVG ] ,
            'with its XML declaration' => [ '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . self::SVG ] ,
            'with a comment first'     => [ '<!-- Made with a drawing program -->' . self::SVG ] ,
            'in UTF-16'                => [ "\xFF\xFE" . mb_convert_encoding( '<?xml version="1.0" encoding="UTF-16"?>' . self::SVG , 'UTF-16LE' , 'UTF-8' ) ] ,
            'with a prefix'            => [ '<s:svg xmlns:s="http://www.w3.org/2000/svg" viewBox="0 0 24 24"/>' ] ,
        ] ;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function others() :array
    {
        return
        [
            'nothing'                 => [ '' ] ,
            'a text'                  => [ 'Notes of the day' ] ,
            'a tag not closed'        => [ '<svg xmlns="http://www.w3.org/2000/svg"><path>' ] ,
            'a SVG without its space' => [ '<svg viewBox="0 0 24 24"/>' ] ,
            'another document'        => [ '<page xmlns="http://www.w3.org/2000/svg"/>' ] ,
        ] ;
    }

    #[DataProvider( 'drawings' )]
    public function testReadsASvg( string $content ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $document = readSvg( $this->file ) ;

        $this->assertInstanceOf( DOMDocument::class , $document ) ;
        $this->assertSame( '0 0 24 24' , $document->documentElement?->getAttribute( 'viewBox' ) ) ;
    }

    #[DataProvider( 'others' )]
    public function testWhatIsNotASvgIsNull( string $content ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertNull( readSvg( $this->file ) ) ;
    }

    public function testAPathThatIsNotAFileIsNull() :void
    {
        $this->assertNull( readSvg( $this->file . '.missing' ) ) ;
        $this->assertNull( readSvg( sys_get_temp_dir()         ) ) ;
    }

    public function testLeavesTheErrorsOfTheCallerAsTheyWereSet() :void
    {
        file_put_contents( $this->file , '<svg' ) ;

        $before = libxml_use_internal_errors( false ) ;

        try
        {
            $this->assertNull( readSvg( $this->file ) ) ;
            $this->assertFalse( libxml_use_internal_errors( false ) ) ;
            $this->assertSame( [] , libxml_get_errors() ) ;
        }
        finally
        {
            libxml_use_internal_errors( $before ) ;
        }
    }
}
