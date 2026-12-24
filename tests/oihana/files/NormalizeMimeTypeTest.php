<?php

namespace tests\oihana\files ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use oihana\files\enums\FileMimeType ;
use oihana\files\enums\MimeTypeAlias ;

use function oihana\files\normalizeMimeType ;

/**
 * The reference name of a format, whichever name it is given under.
 */
#[CoversFunction( 'oihana\files\normalizeMimeType' )]
final class NormalizeMimeTypeTest extends TestCase
{
    protected function setUp() :void
    {
        FileMimeType::resetCaches() ;
    }

    /**
     * The names finfo reports for a WAV, a raw AAC stream, an M4A, an RTF, an XML document and an M4V, where the
     * catalogue knows another one.
     */
    public function testAnAliasReportedByFinfoBecomesItsReferenceName() :void
    {
        $this->assertSame( FileMimeType::WAV , normalizeMimeType( 'audio/x-wav'         ) ) ;
        $this->assertSame( FileMimeType::AAC , normalizeMimeType( 'audio/x-hx-aac-adts' ) ) ;
        $this->assertSame( 'audio/mp4'       , normalizeMimeType( 'audio/x-m4a'         ) ) ;
        $this->assertSame( FileMimeType::RTF , normalizeMimeType( 'text/rtf'            ) ) ;
        $this->assertSame( FileMimeType::XML , normalizeMimeType( 'text/xml'            ) ) ;
        $this->assertSame( FileMimeType::MP4 , normalizeMimeType( 'video/x-m4v'         ) ) ;
    }

    /**
     * A sound written in a WebM is not a film : each keeps its type.
     */
    public function testAVoiceRecordingIsNotAVideo() :void
    {
        $this->assertSame( FileMimeType::WEBM_AUDIO , normalizeMimeType( 'audio/webm;codecs=opus' ) ) ;
        $this->assertSame( FileMimeType::WEBM       , normalizeMimeType( 'video/webm'             ) ) ;
    }

    public function testAnOlderNameBecomesItsReferenceName() :void
    {
        $this->assertSame( FileMimeType::WAV  , normalizeMimeType( 'audio/wave'         ) ) ;
        $this->assertSame( FileMimeType::WAV  , normalizeMimeType( 'audio/vnd.wave'     ) ) ;
        $this->assertSame( FileMimeType::AAC  , normalizeMimeType( 'audio/x-aac'        ) ) ;
        $this->assertSame( FileMimeType::FLAC , normalizeMimeType( 'audio/x-flac'       ) ) ;
        $this->assertSame( FileMimeType::BMP  , normalizeMimeType( 'image/x-ms-bmp'     ) ) ;
        $this->assertSame( FileMimeType::GZ   , normalizeMimeType( 'application/x-gzip' ) ) ;
    }

    public function testTheCaseAndTheParametersDoNotCount() :void
    {
        $this->assertSame( FileMimeType::XML , normalizeMimeType( 'Text/XML; charset=utf-8' ) ) ;
        $this->assertSame( FileMimeType::WAV , normalizeMimeType( ' AUDIO/WAV ; codecs=1 '  ) ) ;
    }

    public function testAReferenceNameStaysAsItIs() :void
    {
        $this->assertSame( FileMimeType::PNG , normalizeMimeType( FileMimeType::PNG ) ) ;
        $this->assertSame( FileMimeType::WAV , normalizeMimeType( FileMimeType::WAV ) ) ;
    }

    public function testANameWithoutAliasComesBackCleaned() :void
    {
        $this->assertSame( 'application/x-unknown' , normalizeMimeType( 'Application/X-Unknown; v=2' ) ) ;
        $this->assertSame( '' , normalizeMimeType( '' ) ) ;
    }

    /**
     * Every alias must lead to a name the catalogue knows, or it would still find no extension.
     */
    public function testEveryAliasLeadsToANameTheCatalogueKnows() :void
    {
        foreach( MimeTypeAlias::ALIASES as $alias => $reference )
        {
            $this->assertNotNull( FileMimeType::getConstant( $reference ) , "$alias leads to $reference, unknown to FileMimeType" ) ;
        }
    }

    /**
     * An alias that the catalogue knew as another format would be read two ways — the second name of the same format,
     * `audio/x-m4a` in `M4A`, is not another one ; and an alias written with capitals would never be matched, the name
     * being lower-cased first.
     */
    public function testEveryAliasIsALowerCaseNameThatIsNoOtherFormat() :void
    {
        foreach( MimeTypeAlias::ALIASES as $alias => $reference )
        {
            $this->assertSame( strtolower( $alias ) , $alias , "$alias must be lower-case" ) ;
            $this->assertContains( FileMimeType::getConstant( $alias ) , [ null , FileMimeType::getConstant( $reference ) ] , "$alias is another format of FileMimeType" ) ;
        }
    }
}
