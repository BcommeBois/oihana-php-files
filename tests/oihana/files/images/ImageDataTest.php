<?php

namespace tests\oihana\files\images ;

use oihana\files\images\ImageData ;

use PHPUnit\Framework\Attributes\CoversClass ;
use PHPUnit\Framework\TestCase ;

/**
 * The data of a photo : whether it gives its position, whether it lies on its side.
 */
#[CoversClass( ImageData::class )]
final class ImageDataTest extends TestCase
{
    public function testAPositionNeedsBothCoordinates() :void
    {
        $this->assertTrue( new ImageData( latitude : 43.6 , longitude : 1.4 )->hasLocation() ) ;
        $this->assertFalse( new ImageData( latitude : 43.6 )->hasLocation() ) ;
        $this->assertFalse( new ImageData()->hasLocation() ) ;
    }

    public function testThePhotoLiesOnItsSideFromTheOrientationFive() :void
    {
        foreach ( [ 5 , 6 , 7 , 8 ] as $orientation )
        {
            $this->assertTrue( new ImageData( orientation : $orientation )->isTurned() , (string) $orientation ) ;
        }

        foreach ( [ null , 1 , 2 , 3 , 4 ] as $orientation )
        {
            $this->assertFalse( new ImageData( orientation : $orientation )->isTurned() , (string) $orientation ) ;
        }
    }
}
