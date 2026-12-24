<?php

namespace tests\oihana\files\tracks ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use oihana\files\enums\TrackType ;

use function oihana\files\tracks\readWebmTracks ;

/**
 * What the tracks of a WebM hold.
 */
#[CoversFunction( 'oihana\files\tracks\readWebmTracks' )]
final class ReadWebmTracksTest extends TestCase
{
    use TrackFixturesTrait ;

    /**
     * @return array<string, array{0: string, 1: list<string>|null}>
     */
    public static function files() :array
    {
        $head    = self::webmHead() ;
        $segment = "\x18\x53\x80\x67" ;
        $sound   = self::webmTracks( 2 ) ;
        $void    = self::element( "\xEC" , str_repeat( "\x00" , 20 ) ) ;
        $long    = self::element( "\x16\x54\xAE\x6B" , self::element( "\xAE" , "\x83\x89" . str_repeat( "\x00" , 8 ) . "\x02" ) ) ;

        return
        [
            'a sound'                               => [ self::webm( 2 )                                    , [ TrackType::AUDIO ] ] ,
            'a film'                                => [ self::webm( 1 , 2 )                                , [ TrackType::VIDEO , TrackType::AUDIO ] ] ,
            'pictures and sound in the same track'  => [ self::webm( 3 )                                    , [ TrackType::VIDEO ] ] ,
            'a sound and its subtitles'             => [ self::webm( 2 , 17 )                               , [ TrackType::AUDIO , TrackType::OTHER ] ] ,
            'a content whose length is known'       => [ $head . self::element( $segment , $void . $sound ) , [ TrackType::AUDIO ] ] ,
            'a content that is cut'                 => [ $head . $segment . "\x1F\x00\x00\x00" . $sound     , [ TrackType::AUDIO ] ] ,
            'no track'                              => [ self::webm()                                       , []                   ] ,
            'a type written on too many bytes'      => [ $head . $long                                      , [ TrackType::OTHER ] ] ,
            'cut in its tracks'                     => [ substr( self::webm( 2 ) , 0 , -2 )                 , null ] ,
            'without tracks'                        => [ $head . self::element( $segment , $void )          , null ] ,
            'an element longer than the file'       => [ $head . "\xEC\x1F\x00\x00\x00" . $sound            , null ] ,
            'an element whose length is not known'  => [ $head . "\xEC\xFF" . $sound                        , null ] ,
            'a name that is not one'                => [ $head . "\x00\x81\x00" . $sound                    , null ] ,
            'too many elements'                     => [ $head . str_repeat( "\xEC\x80" , 5000 ) . $sound   , null ] ,
            'without its first element'             => [ $sound                                             , null ] ,
            'a text'                                => [ 'Just some text, and nothing else.'                , null ] ,
            'nothing'                               => [ ''                                                 , null ] ,
        ] ;
    }

    /**
     * @param list<string>|null $expected
     */
    #[DataProvider( 'files' )]
    public function testReadsTheTracks( string $bytes , ?array $expected ) :void
    {
        $this->assertSame( $expected , readWebmTracks( self::stream( $bytes ) ) ) ;
    }

    public function testReadsFromTheStartWhereverTheStreamIs() :void
    {
        $stream = self::stream( self::webm( 2 ) ) ;

        fseek( $stream , 0 , SEEK_END ) ;

        $this->assertSame( [ TrackType::AUDIO ] , readWebmTracks( $stream ) ) ;
    }

    /**
     * Wherever a file is cut, the answer is the tracks or nothing — never a part of them, never an error.
     */
    public function testAFileCutAnywhereNeverGivesAPartOfItsTracks() :void
    {
        $bytes = self::webm( 2 , 1 ) ;
        $whole = strlen( $bytes ) ;

        for ( $length = 0 ; $length < $whole ; $length++ )
        {
            $this->assertNull( readWebmTracks( self::stream( substr( $bytes , 0 , $length ) ) ) , "cut at $length" ) ;
        }
    }
}
