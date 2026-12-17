<?php

namespace oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\ExifType ;

/**
 * One entry of an EXIF block, to be written by {@see buildExifProfile()} : its number, its type, its values.
 *
 * An entry is checked when it is made, so that a block is never written false : a number from 0 to 65535, a type
 * {@see ExifType} knows, a text without a NUL byte, numbers within their type, fractions whose denominator is not
 * zero, at least one value.
 *
 * ```php
 * use oihana\files\enums\ExifTag ;
 * use oihana\files\enums\ExifType ;
 * use oihana\files\images\ExifEntry ;
 *
 * ExifEntry::text( ExifTag::MAKE , 'Fictive' ) ;
 * ExifEntry::numbers( ExifTag::ORIENTATION , ExifType::SHORT , [ 6 ] ) ;
 * ExifEntry::fractions( ExifTag::GPS_LATITUDE , [ [ 43 , 1 ] , [ 36 , 1 ] , [ 1692 , 100 ] ] ) ;
 * ```
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
final readonly class ExifEntry
{
    /**
     * Creates an entry.
     *
     * @param int                                    $tag    The number of the entry, from 0 to 65535 ({@see \oihana\files\enums\ExifTag}).
     * @param int                                    $type   The type of its values ({@see ExifType}).
     * @param string|array<mixed>                    $values A text (`ASCII`), bytes (`UNDEFINED`), a list of numbers,
     *                                                       or a list of fractions, each a numerator and a denominator
     *                                                       — checked here, whatever the caller gives.
     *
     * @throws InvalidArgumentException When the entry would write a false block.
     */
    public function __construct
    (
        public int          $tag ,
        public int          $type ,
        public string|array $values ,
    )
    {
        if ( $tag < 0 || $tag > 0xFFFF )
        {
            throw new InvalidArgumentException( sprintf( 'An EXIF tag is a number from 0 to 65535, %d given.' , $tag ) ) ;
        }

        if ( !isset( ExifType::SIZES[ $type ] ) )
        {
            throw new InvalidArgumentException( sprintf( 'The EXIF type %d is not one ExifType knows.' , $type ) ) ;
        }

        if ( $type === ExifType::ASCII || $type === ExifType::UNDEFINED )
        {
            if ( !is_string( $values ) )
            {
                throw new InvalidArgumentException( sprintf( 'The EXIF entry 0x%04X takes a string.' , $tag ) ) ;
            }

            if ( $type === ExifType::ASCII && str_contains( $values , "\0" ) )
            {
                throw new InvalidArgumentException( sprintf( 'The text of the EXIF entry 0x%04X holds a NUL byte, which would end it.' , $tag ) ) ;
            }

            if ( $type === ExifType::UNDEFINED && $values === '' )
            {
                throw new InvalidArgumentException( sprintf( 'The EXIF entry 0x%04X has no byte.' , $tag ) ) ;
            }

            $this->integers = [] ;

            return ;
        }

        if ( !is_array( $values ) || $values === [] || !array_is_list( $values ) )
        {
            throw new InvalidArgumentException( sprintf( 'The EXIF entry 0x%04X takes a list of at least one value.' , $tag ) ) ;
        }

        $integers = [] ;

        foreach ( $values as $value )
        {
            if ( $type === ExifType::RATIONAL || $type === ExifType::SRATIONAL )
            {
                $signed = $type === ExifType::SRATIONAL ;

                if ( !is_array( $value ) || count( $value ) !== 2 || !is_int( $value[ 0 ] ?? null ) || !is_int( $value[ 1 ] ?? null ) || !self::fits( $value[ 0 ] , $signed ) || !self::fits( $value[ 1 ] , $signed ) )
                {
                    throw new InvalidArgumentException( sprintf( 'A fraction of the EXIF entry 0x%04X is two integers of 32 bits, a numerator and a denominator.' , $tag ) ) ;
                }

                if ( $value[ 1 ] === 0 )
                {
                    throw new InvalidArgumentException( sprintf( 'A fraction of the EXIF entry 0x%04X has a zero denominator.' , $tag ) ) ;
                }

                $integers[] = $value[ 0 ] ;
                $integers[] = $value[ 1 ] ;

                continue ;
            }

            [ $min , $max ] = match( $type )
            {
                ExifType::BYTE  => [ 0 , 0xFF ] ,
                ExifType::SHORT => [ 0 , 0xFFFF ] ,
                ExifType::LONG  => [ 0 , 0xFFFFFFFF ] ,
                default         => [ -0x80000000 , 0x7FFFFFFF ] ,
            } ;

            if ( !is_int( $value ) || $value < $min || $value > $max )
            {
                throw new InvalidArgumentException( sprintf( 'A value of the EXIF entry 0x%04X is not an integer from %d to %d.' , $tag , $min , $max ) ) ;
            }

            $integers[] = $value ;
        }

        $this->integers = $integers ;
    }

    /**
     * The integers of the values, once checked : each number, or the numerator and the denominator of each fraction.
     *
     * @var list<int>
     */
    private array $integers ;

    /**
     * The bytes of the values, in the order asked.
     *
     * @param bool $littleEndian Whether the block is written in the little-endian order (`II`).
     *
     * @return string
     */
    public function bytes( bool $littleEndian = false ) :string
    {
        if ( is_string( $this->values ) )
        {
            return $this->type === ExifType::ASCII ? $this->values . "\0" : $this->values ;
        }

        $format = match( $this->type )
        {
            ExifType::BYTE  => 'C' ,
            ExifType::SHORT => $littleEndian ? 'v' : 'n' ,
            default         => $littleEndian ? 'V' : 'N' ,
        } ;

        $bytes = '' ;

        foreach ( $this->integers as $integer )
        {
            $bytes .= pack( $format , $integer & 0xFFFFFFFF ) ;
        }

        return $bytes ;
    }

    /**
     * The number of values, as the entry writes it : the characters of a text with its ending NUL, the bytes, the
     * numbers, the fractions.
     *
     * @return int
     */
    public function count() :int
    {
        return is_string( $this->values ) ? strlen( $this->bytes() ) : count( $this->values ) ;
    }

    /**
     * An entry of fractions, each a numerator and a denominator.
     *
     * @param int                         $tag       The number of the entry.
     * @param list<array{0: int, 1: int}> $fractions The fractions.
     * @param bool                        $signed    Whether they are signed (`SRATIONAL`), or not (`RATIONAL`).
     *
     * @return self
     *
     * @throws InvalidArgumentException When a fraction does not fit its type, or has a zero denominator.
     */
    public static function fractions( int $tag , array $fractions , bool $signed = false ) :self
    {
        return new self( $tag , $signed ? ExifType::SRATIONAL : ExifType::RATIONAL , $fractions ) ;
    }

    /**
     * An entry of integers : bytes, shorts, longs or signed longs.
     *
     * @param int       $tag     The number of the entry.
     * @param int       $type    {@see ExifType::BYTE}, {@see ExifType::SHORT}, {@see ExifType::LONG} or {@see ExifType::SLONG}.
     * @param list<int> $numbers The numbers.
     *
     * @return self
     *
     * @throws InvalidArgumentException When a number does not fit its type, or the type is not one of integers.
     */
    public static function numbers( int $tag , int $type , array $numbers ) :self
    {
        if ( !in_array( $type , [ ExifType::BYTE , ExifType::SHORT , ExifType::LONG , ExifType::SLONG ] , true ) )
        {
            throw new InvalidArgumentException( sprintf( 'The EXIF type %d is not a type of integers.' , $type ) ) ;
        }

        return new self( $tag , $type , $numbers ) ;
    }

    /**
     * An entry of text.
     *
     * @param int    $tag  The number of the entry.
     * @param string $text The text, without its ending NUL.
     *
     * @return self
     *
     * @throws InvalidArgumentException When the text holds a NUL byte.
     */
    public static function text( int $tag , string $text ) :self
    {
        return new self( $tag , ExifType::ASCII , $text ) ;
    }

    /**
     * Whether an integer fits 32 bits, signed or not.
     */
    private static function fits( int $value , bool $signed ) :bool
    {
        return $signed ? $value >= -0x80000000 && $value <= 0x7FFFFFFF : $value >= 0 && $value <= 0xFFFFFFFF ;
    }
}
