<?php

namespace tests\oihana\files\images ;

use oihana\files\exceptions\FileException ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\getSvgDimensions ;

/**
 * The shape of a SVG, by its attributes, else by its `viewBox`.
 */
#[CoversFunction( 'oihana\files\images\getSvgDimensions' )]
final class GetSvgDimensionsTest extends TestCase
{
    /**
     * The file each content is written in.
     */
    private string $file ;

    protected function setUp() :void
    {
        $this->file = (string) tempnam( sys_get_temp_dir() , 'get_svg_dimensions_' ) ;
    }

    protected function tearDown() :void
    {
        unlink( $this->file ) ;
    }

    /**
     * @return array<string, array{0: string, 1: array{0: int, 1: int}|null}>
     */
    public static function roots() :array
    {
        return
        [
            'the attributes'                         => [ 'width="256" height="90"'                                , [ 256     , 90      ] ] ,
            'the attributes in pixels'               => [ 'width="256px" height=" 90 PX "'                         , [ 256     , 90      ] ] ,
            'the attributes before the viewBox'      => [ 'width="48" height="16" viewBox="0 0 246 80"'            , [ 48      , 16      ] ] ,
            'the viewBox alone'                      => [ 'viewBox="0 0 246 80"'                                   , [ 246     , 80      ] ] ,
            'the viewBox with commas'                => [ 'viewBox="0,0 , 246,80"'                                 , [ 246     , 80      ] ] ,
            'the viewBox on several lines'           => [ "viewBox=\" 0 0\n\t246   80 \""                          , [ 246     , 80      ] ] ,
            'the viewBox that starts below zero'     => [ 'viewBox="-10 -10 246 80"'                               , [ 246     , 80      ] ] ,
            'the viewBox with an exponent'           => [ 'viewBox="0 0 2.46e2 80"'                                , [ 246     , 80      ] ] ,
            'a percentage, the viewBox'              => [ 'width="100%" height="100%" viewBox="0 0 246 80"'        , [ 246     , 80      ] ] ,
            'an em, the viewBox'                     => [ 'width="1em" height="1em" viewBox="0 0 246 80"'          , [ 246     , 80      ] ] ,
            'millimetres, the viewBox'               => [ 'width="65mm" height="21mm" viewBox="0 0 246 80"'        , [ 246     , 80      ] ] ,
            'one attribute only, the viewBox'        => [ 'width="123" viewBox="0 0 246 80"'                       , [ 246     , 80      ] ] ,
            'an attribute at zero, the viewBox'      => [ 'width="0" height="0" viewBox="0 0 246 80"'              , [ 246     , 80      ] ] ,
            'an attribute below zero, the viewBox'   => [ 'width="-5" height="10" viewBox="0 0 246 80"'            , [ 246     , 80      ] ] ,
            'an attribute too large, the viewBox'    => [ 'width="1e300" height="10" viewBox="0 0 246 80"'         , [ 246     , 80      ] ] ,
            'a side is rounded'                      => [ 'viewBox="0 0 24.6 8.4"'                                 , [ 25      , 8       ] ] ,
            'a side is 1 at least'                   => [ 'viewBox="0 0 0.4 0.2"'                                  , [ 1       , 1       ] ] ,
            'a million is taken'                     => [ 'viewBox="0 0 1000000 1000000"'                          , [ 1000000 , 1000000 ] ] ,
            'more than a million tells nothing'      => [ 'viewBox="0 0 1000001 80"'                               , null ] ,
            'a viewBox at zero tells nothing'        => [ 'viewBox="0 0 0 80"'                                     , null ] ,
            'a viewBox of three numbers'             => [ 'viewBox="0 0 246"'                                      , null ] ,
            'a viewBox of five numbers'              => [ 'viewBox="0 0 246 80 1"'                                 , null ] ,
            'a viewBox that is not made of numbers'  => [ 'viewBox="0 0 wide high"'                                , null ] ,
            'millimetres alone tell nothing'         => [ 'width="65mm" height="21mm"'                             , null ] ,
            'nothing'                                => [ ''                                                       , null ] ,
        ] ;
    }

    /**
     * @param array{0: int, 1: int}|null $expected
     */
    #[DataProvider( 'roots' )]
    public function testReadsTheRoot( string $attributes , ?array $expected ) :void
    {
        file_put_contents( $this->file , sprintf( '<svg xmlns="http://www.w3.org/2000/svg" %s><path d="M3 3h18v18H3z"/></svg>' , $attributes ) ) ;

        $this->assertSame( $expected , getSvgDimensions( $this->file ) ) ;
    }

    public function testASvgDrawnInAnotherIsNotTheRoot() :void
    {
        file_put_contents( $this->file , '<svg xmlns="http://www.w3.org/2000/svg"><svg width="48" height="16" viewBox="0 0 246 80"/></svg>' ) ;

        $this->assertNull( getSvgDimensions( $this->file ) ) ;
    }

    public function testAFileThatIsNotASvgIsNull() :void
    {
        foreach ( [ 'Notes of the day' , '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">' , '<page width="48" height="16"/>' ] as $content )
        {
            file_put_contents( $this->file , $content ) ;

            $this->assertNull( getSvgDimensions( $this->file ) ) ;
        }
    }

    public function testAMissingFileThrows() :void
    {
        $this->expectException( FileException::class ) ;

        getSvgDimensions( $this->file . '.missing' ) ;
    }
}
