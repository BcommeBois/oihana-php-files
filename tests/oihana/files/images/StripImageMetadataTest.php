<?php

namespace tests\oihana\files\images ;

use oihana\files\enums\ImageProfile ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\images\stripImageMetadata ;

/**
 * The hidden data of an image removed — a position, a comment — and its color profile kept.
 */
#[CoversFunction( 'oihana\files\images\stripImageMetadata' )]
final class StripImageMetadataTest extends TestCase
{
    use ImageFixturesTrait ;

    public function testThePhotoCarriesItsDataBeforehand() :void
    {
        $image = self::photo() ;

        $this->assertSame( [ ImageProfile::ICC , ImageProfile::XMP ] , self::profileNames( $image ) ) ;
        $this->assertSame( 'a secret place' , $image->getImageProperty( self::COMMENT ) ) ;
    }

    public function testTheHiddenDataAreRemovedAndTheColorProfileKept() :void
    {
        $image  = self::photo() ;
        $result = stripImageMetadata( $image ) ;

        $this->assertSame( $image , $result ) ;
        $this->assertSame( [ ImageProfile::ICC ] , self::profileNames( $image ) ) ;
        $this->assertSame( self::colorProfile() , $image->getImageProfile( ImageProfile::ICC ) ) ;
        $this->assertNotSame( 'a secret place' , $image->getImageProperty( self::COMMENT ) ) ;
    }

    public function testTheColorProfileGoesTooWhenAsked() :void
    {
        $image = stripImageMetadata( self::photo() , false ) ;

        $this->assertSame( [] , self::profileNames( $image ) ) ;
    }

    public function testAnImageWithoutDataStaysWithout() :void
    {
        $image = stripImageMetadata( self::cornerImage() ) ;

        $this->assertSame( [] , self::profileNames( $image ) ) ;
        $this->assertTrue( self::isRed( $image , 0 , 0 ) ) ;
    }
}
