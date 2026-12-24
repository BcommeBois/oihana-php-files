<?php

namespace tests\oihana\files ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use tests\oihana\files\tracks\TrackFixturesTrait ;

use function oihana\files\getMimeType ;
use function oihana\files\getSoundMimeType ;

/**
 * The type of sound of an MP4 or of a WebM without pictures.
 */
#[CoversFunction( 'oihana\files\getSoundMimeType' )]
final class GetSoundMimeTypeTest extends TestCase
{
    use TrackFixturesTrait ;

    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'sound_mime_type_' ) ;
    }

    protected function tearDown() :void
    {
        unlink( $this->file ) ;
    }

    /**
     * Each content, the type finfo reports for it, and the type of sound expected.
     *
     * @return array<string, array{0: string, 1: string, 2: string|null}>
     */
    public static function contents() :array
    {
        return
        [
            'a voice in an MP4'          => [ self::ftyp()         . self::moov( 'soun' )          , 'video/mp4'       , 'audio/mp4'  ] ,
            'a voice in pieces'          => [ self::ftyp( 'iso5' ) . self::moov( 'soun' )          , 'video/mp4'       , 'audio/mp4'  ] ,
            'a voice and its subtitles'  => [ self::ftyp()         . self::moov( 'soun' , 'sbtl' ) , 'video/mp4'       , 'audio/mp4'  ] ,
            'a voice in a WebM'          => [ self::webm( 2 )                                      , 'video/webm'      , 'audio/webm' ] ,
            'a film in an MP4'           => [ self::ftyp()         . self::moov( 'vide' , 'soun' ) , 'video/mp4'       , null ] ,
            'a film in a WebM'           => [ self::webm( 1 , 2 )                                  , 'video/webm'      , null ] ,
            'a silent film'              => [ self::ftyp()         . self::moov( 'vide' )          , 'video/mp4'       , null ] ,
            'an MP4 without any track'   => [ self::ftyp()         . self::moov()                  , 'video/mp4'       , null ] ,
            'an MP4 that is cut'         => [ self::ftyp()                                         , 'video/mp4'       , null ] ,
            'a WebM that is cut'         => [ self::webmHead()                                     , 'video/webm'      , null ] ,
            'an M4A, already a sound'    => [ self::ftyp( 'M4A ' ) . self::moov( 'soun' )          , 'audio/x-m4a'     , null ] ,
            'a sound alone in a MOV'     => [ self::ftyp( 'qt  ' ) . self::moov( 'soun' )          , 'video/quicktime' , null ] ,
            'a text'                     => [ "Just some text.\n"                                  , 'text/plain'      , null ] ,
        ] ;
    }

    #[DataProvider( 'contents' )]
    public function testTellsASound( string $content , string $reported , ?string $expected ) :void
    {
        file_put_contents( $this->file , $content ) ;

        $this->assertSame( $reported , getMimeType( $this->file ) , 'what finfo reports' ) ;
        $this->assertSame( $expected , getSoundMimeType( $this->file ) ) ;
    }

    public function testAnEmptyFileIsNotASound() :void
    {
        $this->assertNull( getSoundMimeType( $this->file ) ) ;
    }

    public function testAPathThatIsNotAFileIsNotASound() :void
    {
        $this->assertNull( getSoundMimeType( $this->file . '.missing' ) ) ;
        $this->assertNull( getSoundMimeType( sys_get_temp_dir() ) ) ;
        $this->assertNull( getSoundMimeType( '' ) ) ;
    }
}
