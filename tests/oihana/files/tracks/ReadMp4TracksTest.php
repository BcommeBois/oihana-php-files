<?php

namespace tests\oihana\files\tracks ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use oihana\files\enums\TrackType ;

use function oihana\files\tracks\readMp4Tracks ;

/**
 * What the tracks of an MP4 hold.
 */
#[CoversFunction( 'oihana\files\tracks\readMp4Tracks' )]
final class ReadMp4TracksTest extends TestCase
{
    use TrackFixturesTrait ;

    /**
     * @return array<string, array{0: string, 1: list<string>|null}>
     */
    public static function files() :array
    {
        $sound = self::moov( 'soun' ) ;
        $media = self::box( 'mdat' , str_repeat( "\xFF" , 100 ) ) ;
        $large = pack( 'N' , 1 ) . 'mdat' . pack( 'J' , 16 + 100 ) . str_repeat( "\xFF" , 100 ) ;
        $cover = self::box( 'moov' , substr( $sound , 8 ) . self::box( 'udta' , self::box( 'meta' , self::box( 'hdlr' , str_repeat( "\x00" , 8 ) . 'vide' ) ) ) ) ;

        return
        [
            'a sound'                              => [ self::ftyp() . $sound . $media                           , [ TrackType::AUDIO ] ] ,
            'a film'                               => [ self::ftyp() . self::moov( 'vide' , 'soun' ) . $media    , [ TrackType::VIDEO , TrackType::AUDIO ] ] ,
            'pictures'                             => [ self::ftyp() . self::moov( 'pict' , 'auxv' )             , [ TrackType::VIDEO , TrackType::VIDEO ] ] ,
            'a sound and its subtitles'            => [ self::ftyp() . self::moov( 'soun' , 'sbtl' )             , [ TrackType::AUDIO , TrackType::OTHER ] ] ,
            'the tracks at the end'                => [ self::ftyp() . $media . $sound                           , [ TrackType::AUDIO ] ] ,
            'after a length of eight bytes'        => [ self::ftyp() . $large . $sound                           , [ TrackType::AUDIO ] ] ,
            'a last box that goes to the end'      => [ self::ftyp() . "\x00\x00\x00\x00" . substr( $sound , 4 ) , [ TrackType::AUDIO ] ] ,
            'the cover of an album'                => [ self::ftyp() . $cover                                    , [ TrackType::AUDIO ] ] ,
            'no track'                             => [ self::ftyp() . self::moov()                              , []                   ] ,
            'cut after its tracks'                 => [ self::ftyp() . $sound . substr( $media , 0 , 20 )        , [ TrackType::AUDIO ] ] ,
            'cut in its tracks'                    => [ self::ftyp() . substr( $sound , 0 , -40 )                , null ] ,
            'cut before its tracks'                => [ self::ftyp() . substr( $media , 0 , 20 )                 , null ] ,
            'without tracks'                       => [ self::ftyp() . $media                                    , null ] ,
            'a length shorter than its own header' => [ self::ftyp() . pack( 'N' , 4 ) . 'free' . $sound         , null ] ,
            'a length of eight bytes, negative'    => [ self::ftyp() . pack( 'N' , 1 ) . 'free' . str_repeat( "\xFF" , 8 ) . $sound , null ] ,
            'a track longer than the description'  => [ self::ftyp() . self::box( 'moov' , pack( 'N' , 5000 ) . 'trak' ) , null ] ,
            'too many boxes'                       => [ self::ftyp() . str_repeat( self::box( 'free' ) , 5000 ) . $sound , null ] ,
            'a text'                               => [ 'Just some text, and nothing else.'                      , null ] ,
            'nothing'                              => [ ''                                                       , null ] ,
        ] ;
    }

    /**
     * @param list<string>|null $expected
     */
    #[DataProvider( 'files' )]
    public function testReadsTheTracks( string $bytes , ?array $expected ) :void
    {
        $this->assertSame( $expected , readMp4Tracks( self::stream( $bytes ) ) ) ;
    }

    public function testReadsFromTheStartWhereverTheStreamIs() :void
    {
        $stream = self::stream( self::ftyp() . self::moov( 'soun' ) ) ;

        fseek( $stream , 0 , SEEK_END ) ;

        $this->assertSame( [ TrackType::AUDIO ] , readMp4Tracks( $stream ) ) ;
    }

    /**
     * Wherever a file is cut, the answer is the tracks or nothing — never a part of them, never an error.
     */
    public function testAFileCutAnywhereNeverGivesAPartOfItsTracks() :void
    {
        $bytes = self::ftyp() . self::moov( 'soun' , 'vide' ) ;
        $whole = strlen( $bytes ) ;

        for ( $length = 0 ; $length < $whole ; $length++ )
        {
            $this->assertNull( readMp4Tracks( self::stream( substr( $bytes , 0 , $length ) ) ) , "cut at $length" ) ;
        }
    }
}
