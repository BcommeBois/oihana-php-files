<?php

namespace tests\oihana\files\images ;

use oihana\files\enums\CompassPoint ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\exifDegrees ;

/**
 * An EXIF coordinate in decimal degrees : the four sides, and what is no coordinate.
 */
#[CoversFunction( 'oihana\files\images\exifDegrees' )]
final class ExifDegreesTest extends TestCase
{
    public function testTheNorthAndTheEastArePositive() :void
    {
        $this->assertEqualsWithDelta( 43.6047 , exifDegrees( [ 43.0 , 36.0 , 16.92 ] , CompassPoint::NORTH ) , 0.000001 ) ;
        $this->assertEqualsWithDelta( 1.4442  , exifDegrees( [ 1.0 , 26.0 , 39.12 ] , CompassPoint::EAST ) , 0.000001 ) ;
    }

    public function testTheSouthAndTheWestAreNegative() :void
    {
        $this->assertEqualsWithDelta( -43.6047 , exifDegrees( [ 43.0 , 36.0 , 16.92 ] , CompassPoint::SOUTH ) , 0.000001 ) ;
        $this->assertEqualsWithDelta( -1.4442  , exifDegrees( [ 1 , 26 , 39.12 ] , CompassPoint::WEST ) , 0.000001 ) ;
    }

    public function testWhatIsNoCoordinateGivesNull() :void
    {
        $this->assertNull( exifDegrees( [ 43.0 , 36.0 ] , CompassPoint::NORTH ) , 'two numbers' ) ;
        $this->assertNull( exifDegrees( [ 43.0 , null , 16.92 ] , CompassPoint::NORTH ) , 'a zero denominator' ) ;
        $this->assertNull( exifDegrees( [ 43.0 , 36.0 , 16.92 ] , 'X' ) , 'an unknown side' ) ;
        $this->assertNull( exifDegrees( [ 43.0 , 36.0 , 16.92 ] , null ) , 'no side' ) ;
        $this->assertNull( exifDegrees( 43.6 , CompassPoint::NORTH ) , 'one number' ) ;
    }
}
