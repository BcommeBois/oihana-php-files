<?php

namespace tests\oihana\files\images ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\exifDateTime ;

/**
 * An EXIF date in ISO 8601 : with and without its offset, and what is no date.
 */
#[CoversFunction( 'oihana\files\images\exifDateTime' )]
final class ExifDateTimeTest extends TestCase
{
    public function testADateTakesItsOffset() :void
    {
        $this->assertSame( '2026-05-14T10:32:07+02:00' , exifDateTime( '2026:05:14 10:32:07' , '+02:00' ) ) ;
        $this->assertSame( '2026-05-14T10:32:07-05:30' , exifDateTime( '2026:05:14 10:32:07' , '-05:30' ) ) ;
    }

    public function testADateWithoutAReadableOffsetComesWithout() :void
    {
        $this->assertSame( '2026-05-14T10:32:07' , exifDateTime( '2026:05:14 10:32:07' ) ) ;
        $this->assertSame( '2026-05-14T10:32:07' , exifDateTime( ' 2026:05:14 10:32:07 ' , '+2h' ) ) ;
        $this->assertSame( '2026-05-14T10:32:07' , exifDateTime( '2026:05:14 10:32:07' , '+25:00' ) ) ;
    }

    public function testWhatIsNoDateGivesNull() :void
    {
        $this->assertNull( exifDateTime( '0000:00:00 00:00:00' ) , 'the date of a camera never set' ) ;
        $this->assertNull( exifDateTime( '2026:02:31 10:32:07' ) , 'a 31st of February' ) ;
        $this->assertNull( exifDateTime( '2026-05-14 10:32:07' ) , 'not the EXIF form' ) ;
        $this->assertNull( exifDateTime( '' ) ) ;
        $this->assertNull( exifDateTime( null ) ) ;
    }
}
