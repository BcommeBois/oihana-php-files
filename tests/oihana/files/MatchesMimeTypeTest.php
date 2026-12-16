<?php

namespace tests\oihana\files ;

use PHPUnit\Framework\Attributes\CoversFunction ;
use PHPUnit\Framework\Attributes\DataProvider ;
use PHPUnit\Framework\TestCase ;

use function oihana\files\matchesMimeType ;

/**
 * A detected type against a list of accepted types, where a type may end with a wildcard.
 */
#[CoversFunction( 'oihana\files\matchesMimeType' )]
final class MatchesMimeTypeTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<string>, 2: bool}>
     */
    public static function cases() :array
    {
        return
        [
            'a full type'                    => [ 'application/pdf'           , [ 'application/pdf' ]               , true  ] ,
            'a wildcard'                     => [ 'image/webp'                , [ 'image/*' ]                       , true  ] ,
            'another family'                 => [ 'application/pdf'           , [ 'image/*' ]                       , false ] ,
            'a type not listed'              => [ 'image/png'                 , [ 'image/webp' ]                    , false ] ,
            'an alias on the detected side'  => [ 'audio/x-wav'               , [ 'audio/wav' ]                     , true  ] ,
            'an alias on the accepted side'  => [ 'audio/wav'                 , [ 'audio/x-wav' ]                   , true  ] ,
            'parameters are dropped'         => [ 'text/plain; charset=utf-8' , [ 'text/plain' ]                    , true  ] ,
            'the case does not count'        => [ 'IMAGE/WEBP'                , [ 'Image/*' ]                       , true  ] ,
            'svg is never by a wildcard'     => [ 'image/svg+xml'             , [ 'image/*' ]                       , false ] ,
            'svg named in full'              => [ 'image/svg+xml'             , [ 'image/*' , 'image/svg+xml' ]     , true  ] ,
            'a prefix is not a family'       => [ 'imagex/png'                , [ 'image/*' ]                       , false ] ,
            'a bare wildcard accepts nothing'=> [ 'image/png'                 , [ '/*' ]                            , false ] ,
            'an empty type'                  => [ ''                          , [ 'image/*' ]                       , false ] ,
            'an empty list'                  => [ 'image/png'                 , []                                  , false ] ,
        ] ;
    }

    /**
     * @param array<string> $accepted
     */
    #[DataProvider( 'cases' )]
    public function testTheTypeIsMatched( string $mimeType , array $accepted , bool $expected ) :void
    {
        $this->assertSame( $expected , matchesMimeType( $mimeType , $accepted ) ) ;
    }

    public function testTheTypesNeverAcceptedByAWildcardCanBeChanged() :void
    {
        $this->assertTrue  ( matchesMimeType( 'image/svg+xml' , [ 'image/*' ] , [] ) ) ;
        $this->assertFalse ( matchesMimeType( 'image/gif'     , [ 'image/*' ] , [ 'image/gif' ] ) ) ;
    }
}
