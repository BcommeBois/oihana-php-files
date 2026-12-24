<?php

namespace tests\oihana\files\tracks ;

/**
 * Builds small MP4 and WebM files, byte by byte : the description of their tracks, without any real sound or picture.
 */
trait TrackFixturesTrait
{
    /**
     * A box of an MP4 : its length, its name, its content.
     */
    private static function box( string $name , string $content = '' ) :string
    {
        return pack( 'N' , 8 + strlen( $content ) ) . $name . $content ;
    }

    /**
     * An element of a WebM : its name, its length, its content.
     */
    private static function element( string $name , string $content = '' ) :string
    {
        return $name . pack( 'N' , 0x10000000 | strlen( $content ) ) . $content ;
    }

    /**
     * The first box of an MP4, that finfo reads.
     */
    private static function ftyp( string $brand = 'isom' ) :string
    {
        return self::box( 'ftyp' , $brand . "\x00\x00\x02\x00" . $brand . 'mp41' ) ;
    }

    /**
     * The box that describes the tracks of an MP4.
     */
    private static function moov( string ...$handlers ) :string
    {
        $tracks = array_map
        (
            fn( string $handler ) :string => self::box( 'trak' , self::box( 'tkhd' , str_repeat( "\x00" , 84 ) ) . self::box
            (
                'mdia' , self::box( 'mdhd' , str_repeat( "\x00" , 24 ) ) . self::box( 'hdlr' , str_repeat( "\x00" , 8 ) . $handler . str_repeat( "\x00" , 13 ) )
            ) ) ,
            $handlers
        ) ;

        return self::box( 'moov' , self::box( 'mvhd' , str_repeat( "\x00" , 100 ) ) . implode( '' , $tracks ) ) ;
    }

    /**
     * An open file that holds the bytes given, read from its start.
     *
     * @return resource
     */
    private static function stream( string $bytes )
    {
        $stream = fopen( 'php://temp' , 'r+b' ) ;

        fwrite( $stream , $bytes ) ;
        rewind( $stream ) ;

        return $stream ;
    }

    /**
     * A WebM whose length is not known, as a browser records it.
     */
    private static function webm( int ...$types ) :string
    {
        return self::webmHead() . "\x18\x53\x80\x67\x01\xFF\xFF\xFF\xFF\xFF\xFF\xFF" . self::webmTracks( ...$types ) ;
    }

    /**
     * The first element of a WebM, that finfo reads.
     */
    private static function webmHead() :string
    {
        return self::element( "\x1A\x45\xDF\xA3" , "\x42\x82\x84webm" ) ;
    }

    /**
     * The element that describes the tracks of a WebM.
     */
    private static function webmTracks( int ...$types ) :string
    {
        $entries = array_map
        (
            fn( int $type ) :string => self::element( "\xAE" , "\xD7\x81\x01" . "\x83\x81" . chr( $type ) ) ,
            $types
        ) ;

        return self::element( "\x16\x54\xAE\x6B" , implode( '' , $entries ) ) ;
    }
}
