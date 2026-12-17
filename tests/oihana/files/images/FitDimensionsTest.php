<?php

namespace tests\oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\ImageFit ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\fitDimensions ;

/**
 * The size of an image fitted into a box, computed without the image : never larger, one pixel at least.
 */
#[CoversFunction( 'oihana\files\images\fitDimensions' )]
final class FitDimensionsTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: int, 2: int, 3: int|null, 4: string, 5: array{0: int, 1: int}}>
     */
    public static function fits() :array
    {
        return
        [
            'contain, by the width'            => [ 4032 , 3024 , 640 , null , ImageFit::CONTAIN , [ 640 , 480 ] ] ,
            'contain, a portrait in a box'     => [ 3024 , 4032 , 640 , 640  , ImageFit::CONTAIN , [ 480 , 640 ] ] ,
            'contain, the height decides'      => [ 1000 , 1000 , 640 , 320  , ImageFit::CONTAIN , [ 320 , 320 ] ] ,
            'contain, never larger'            => [ 120  , 90   , 640 , null , ImageFit::CONTAIN , [ 120 , 90  ] ] ,
            'contain, the exact size'          => [ 640  , 480  , 640 , 480  , ImageFit::CONTAIN , [ 640 , 480 ] ] ,
            'contain, one pixel at least'      => [ 10000 , 2   , 100 , null , ImageFit::CONTAIN , [ 100 , 1   ] ] ,
            'cover, the box'                   => [ 4032 , 3024 , 160 , 160  , ImageFit::COVER   , [ 160 , 160 ] ] ,
            'cover, a square without a height' => [ 4032 , 3024 , 160 , null , ImageFit::COVER   , [ 160 , 160 ] ] ,
            'cover, a wide box'                => [ 3024 , 4032 , 400 , 100  , ImageFit::COVER   , [ 400 , 100 ] ] ,
            'cover, smaller than the box'      => [ 120  , 90   , 160 , 160  , ImageFit::COVER   , [ 90  , 90  ] ] ,
            'cover, too narrow for the box'    => [ 100  , 900  , 400 , 100  , ImageFit::COVER   , [ 100 , 25  ] ] ,
        ] ;
    }

    /**
     * @param array{0: int, 1: int} $expected
     */
    #[DataProvider( 'fits' )]
    public function testTheSizeOfTheFittedImage( int $width , int $height , int $boxWidth , ?int $boxHeight , string $fit , array $expected ) :void
    {
        $this->assertSame( $expected , fitDimensions( $width , $height , $boxWidth , $boxHeight , $fit ) ) ;
    }

    public function testContainIsTheDefault() :void
    {
        $this->assertSame( [ 640 , 480 ] , fitDimensions( 4032 , 3024 , 640 ) ) ;
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: int, 3: int|null, 4: string}>
     */
    public static function refused() :array
    {
        return
        [
            'an image without width' => [ 0    , 3024 , 640 , null , ImageFit::CONTAIN ] ,
            'a negative height'      => [ 4032 , -1   , 640 , null , ImageFit::CONTAIN ] ,
            'a box without width'    => [ 4032 , 3024 , 0   , null , ImageFit::CONTAIN ] ,
            'a box without height'   => [ 4032 , 3024 , 640 , 0    , ImageFit::COVER   ] ,
            'an unknown fit'         => [ 4032 , 3024 , 640 , null , 'stretch'         ] ,
        ] ;
    }

    #[DataProvider( 'refused' )]
    public function testWhatCannotBeFittedIsRefused( int $width , int $height , int $boxWidth , ?int $boxHeight , string $fit ) :void
    {
        $this->expectException( InvalidArgumentException::class ) ;

        fitDimensions( $width , $height , $boxWidth , $boxHeight , $fit ) ;
    }
}
