<?php

namespace tests\oihana\files\enums ;

use oihana\files\enums\ImageFit ;

use PHPUnit\Framework\TestCase ;

/**
 * The two ways an image is fitted into a box.
 */
final class ImageFitTest extends TestCase
{
    public function testTheFits() :void
    {
        $this->assertSame( 'contain' , ImageFit::CONTAIN ) ;
        $this->assertSame( 'cover'   , ImageFit::COVER   ) ;
        $this->assertSame( [ 'contain' , 'cover' ] , ImageFit::enums() ) ;
    }
}
