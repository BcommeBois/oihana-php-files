<?php

namespace tests\oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\IptcTag ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\buildIptcBlock ;
use function oihana\files\images\readImageData ;

/**
 * An IPTC block written : read back by `iptcparse()`, embedded in a JPEG, in UTF-8, record by record ; and refused
 * when a tag or a text is false.
 */
#[CoversFunction( 'oihana\files\images\buildIptcBlock' )]
final class BuildIptcBlockTest extends TestCase
{
    use ImageFixturesTrait ;

    public function testWhatIsWrittenIsReadBack() :void
    {
        $block = buildIptcBlock
        ([
            IptcTag::CAPTION  => 'Façade nord' ,
            IptcTag::KEYWORDS => [ 'bardage' , 'mélèze' ] ,
        ]) ;

        $this->assertSame
        (
            [
                IptcTag::CODED_CHARACTER_SET => [ IptcTag::UTF8 ] ,
                IptcTag::CAPTION             => [ 'Façade nord' ] ,
                IptcTag::KEYWORDS            => [ 'bardage' , 'mélèze' ] ,
            ] ,
            iptcparse( $block )
        ) ;
    }

    public function testAJpegCarriesIt() :void
    {
        $data = readImageData( self::photoJpeg( null , buildIptcBlock( [ IptcTag::BY_LINE => 'Élise Martin' , IptcTag::KEYWORDS => [ 'bardage' ] ] ) ) ) ;

        $this->assertSame( 'Élise Martin' , $data->author ) ;
        $this->assertSame( [ 'bardage' ] , $data->keywords ) ;
    }

    public function testTheRecordsComeInTheirOrder() :void
    {
        $block = buildIptcBlock( [ IptcTag::CAPTION => 'A wall' , IptcTag::CODED_CHARACTER_SET => IptcTag::UTF8 ] ) ;

        $this->assertStringStartsWith( "\x1C\x01\x5A" , $block , 'the record 1 first, even given last' ) ;
        $this->assertSame( 1 , substr_count( $block , IptcTag::UTF8 ) , 'announced once' ) ;
    }

    public function testAnEmptyListWritesNothing() :void
    {
        $this->assertSame( "\x1C\x02\x78\x00\x06A wall" , buildIptcBlock( [ IptcTag::CODED_CHARACTER_SET => [] , IptcTag::CAPTION => 'A wall' ] ) ) ;
        $this->assertSame( '' , buildIptcBlock( [ IptcTag::CODED_CHARACTER_SET => [] ] ) ) ;
    }

    /**
     * @return array<string, array{0: array<string, string|list<string>>}>
     */
    public static function falseTags() :array
    {
        return
        [
            'not a tag'           => [ [ 'caption' => 'A wall' ] ] ,
            'a record beyond 255' => [ [ '256#120' => 'A wall' ] ] ,
            'a dataset beyond 255'=> [ [ '2#300' => 'A wall' ] ] ,
            'a text too long'     => [ [ IptcTag::CAPTION => str_repeat( 'a' , 32768 ) ] ] ,
        ] ;
    }

    /**
     * @param array<string, string|list<string>> $tags
     */
    #[DataProvider( 'falseTags' )]
    public function testAFalseTagOrTextIsRefused( array $tags ) :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        buildIptcBlock( $tags ) ;
    }
}
