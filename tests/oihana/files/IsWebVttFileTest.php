<?php

namespace tests\oihana\files ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\isWebVttFile ;

/**
 * Whether a file is a WebVTT : its first word, its encoding, and one text at least.
 */
#[CoversFunction( 'oihana\files\isWebVttFile' )]
final class IsWebVttFileTest extends TestCase
{
    /**
     * A text of a WebVTT, with its times.
     */
    private const string CUE = "00:01.000 --> 00:04.000\nDéposer la façade.\n" ;

    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'is_web_vtt_file_' ) ;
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
        $file = "WEBVTT\n\n" . self::CUE ;

        return
        [
            'a WebVTT'                          => [ $file                                                                     , true  ] ,
            'with its byte order mark'          => [ "\xEF\xBB\xBF" . $file                                                    , true  ] ,
            'with a title'                      => [ "WEBVTT - The film\n\n" . self::CUE                                       , true  ] ,
            'with a tab after the word'         => [ "WEBVTT\tThe film\n\n" . self::CUE                                        , true  ] ,
            'with CRLF'                         => [ str_replace( "\n" , "\r\n" , $file )                                      , true  ] ,
            'with CR'                           => [ str_replace( "\n" , "\r" , $file )                                        , true  ] ,
            'with hours'                        => [ "WEBVTT\n\n01:00:01.000 --> 101:00:04.000\nHello\n"                       , true  ] ,
            'with a name and settings'          => [ "WEBVTT\n\nintro\n00:01.000 --> 00:04.000 align:start line:0\nHello\n"    , true  ] ,
            'with a note and a style before'    => [ "WEBVTT\n\nNOTE by hand\n\nSTYLE\n::cue { color : red }\n\n" . self::CUE  , true  ] ,
            'without spaces around the arrow'   => [ "WEBVTT\n\n00:01.000-->00:04.000\nHello\n"                                , true  ] ,
            'with the times on the last line'   => [ "WEBVTT\n\n00:01.000 --> 00:04.000"                                       , true  ] ,
            'without a text'                    => [ "WEBVTT\n\nNOTE nothing yet\n"                                            , false ] ,
            'its first word alone'              => [ 'WEBVTT'                                                                  , false ] ,
            'without its first word'            => [ self::CUE                                                                 , false ] ,
            'another first word'                => [ "WEBVTTX\n\n" . self::CUE                                                 , false ] ,
            'its first word in lower case'      => [ "webvtt\n\n" . self::CUE                                                  , false ] ,
            'a line before its first word'      => [ "\n" . $file                                                              , false ] ,
            'in Latin-1'                        => [ mb_convert_encoding( $file , 'ISO-8859-1' , 'UTF-8' )                     , false ] ,
            'in UTF-16'                         => [ "\xFF\xFE" . mb_convert_encoding( $file , 'UTF-16LE' , 'UTF-8' )          , false ] ,
            'times written with a comma'        => [ "WEBVTT\n\n00:00:01,000 --> 00:00:04,000\nHello\n"                        , false ] ,
            'an arrow in a text'                => [ "WEBVTT\n\nFrom 00:01.000 --> 00:04.000\n"                                , false ] ,
            'a time that does not exist'        => [ "WEBVTT\n\n00:61.000 --> 00:64.000\nHello\n"                              , false ] ,
            'a SubRip'                          => [ "1\n00:00:01,000 --> 00:00:04,000\nHello\n"                               , false ] ,
            'nothing'                           => [ ''                                                                        , false ] ,
        ] ;
    }

    #[DataProvider( 'contents' )]
    public function testTellsAWebVtt( string $content , bool $expected ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertSame( $expected , isWebVttFile( $this->file ) ) ;
    }

    public function testReadsTheWholeFile() :void
    {
        $notes = str_repeat( "NOTE a long comment\n\n" , 50000 ) ;

        file_put_contents( $this->file , "WEBVTT\n\n" . $notes . self::CUE ) ;

        $this->assertTrue( isWebVttFile( $this->file ) , 'a text at the end of the file' ) ;

        file_put_contents( $this->file , "WEBVTT\n\n" . self::CUE . $notes . "\xE7" ) ;

        $this->assertFalse( isWebVttFile( $this->file ) , 'a byte that is not UTF-8 at the end of the file' ) ;
    }

    public function testAPathThatIsNotAFileIsNotAWebVtt() :void
    {
        $this->assertFalse( isWebVttFile( $this->file . '.missing' ) ) ;
        $this->assertFalse( isWebVttFile( sys_get_temp_dir() ) ) ;
        $this->assertFalse( isWebVttFile( '' ) ) ;
    }
}
