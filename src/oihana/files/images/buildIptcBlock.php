<?php

namespace oihana\files\images ;

use InvalidArgumentException ;

use oihana\files\enums\IptcTag ;

/**
 * Writes an IPTC block : each tag with its values, as `iptcparse()` reads them back and `iptcembed()` puts them in a
 * JPEG.
 *
 * A tag is named as `iptcparse()` names it, `<record>#<dataset>` ({@see IptcTag}) ; a value is a text, or a list of
 * texts for a tag that repeats, as the keywords — an empty list writes nothing. The block announces UTF-8
 * ({@see IptcTag::CODED_CHARACTER_SET}) unless the tags already give their character set, so that an accent is read
 * back as an accent ; `[ IptcTag::CODED_CHARACTER_SET => [] ]` announces none, for texts in another encoding. The tags
 * are written record by record, as the IPTC asks, each record in the order given.
 *
 * ```php
 * use oihana\files\enums\IptcTag ;
 *
 * use function oihana\files\images\buildIptcBlock ;
 *
 * $block = buildIptcBlock
 * ([
 *     IptcTag::CAPTION  => 'Façade nord' ,
 *     IptcTag::KEYWORDS => [ 'cladding' , 'larch' ] ,
 * ]) ;
 *
 * $jpeg = iptcembed( $block , '/var/uploads/photo.jpg' ) ;
 * ```
 *
 * @param array<string, string|list<string>> $tags The texts, by tag.
 *
 * @return string The IPTC block.
 *
 * @throws InvalidArgumentException When a tag is not `<record>#<dataset>` from 0 to 255, or a text passes the
 *                                  32 767 bytes of a dataset.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
function buildIptcBlock( array $tags ) :string
{
    $marker  = 0x1C ;
    $longest = 0x7FFF ;

    if ( !array_key_exists( IptcTag::CODED_CHARACTER_SET , $tags ) )
    {
        $tags = [ IptcTag::CODED_CHARACTER_SET => IptcTag::UTF8 ] + $tags ;
    }

    $datasets = [] ;

    foreach ( $tags as $tag => $values )
    {
        if ( preg_match( '/^(\d{1,3})#(\d{1,3})$/' , (string) $tag , $match ) !== 1 || (int) $match[ 1 ] > 255 || (int) $match[ 2 ] > 255 )
        {
            throw new InvalidArgumentException( sprintf( 'An IPTC tag is "<record>#<dataset>", each from 0 to 255 : "%s" given.' , $tag ) ) ;
        }

        foreach ( is_array( $values ) ? $values : [ $values ] as $value )
        {
            if ( strlen( $value ) > $longest )
            {
                throw new InvalidArgumentException( sprintf( 'The text of the IPTC tag "%s" takes %d bytes, more than the %d of a dataset.' , $tag , strlen( $value ) , $longest ) ) ;
            }

            $datasets[] = [ (int) $match[ 1 ] , chr( $marker ) . chr( (int) $match[ 1 ] ) . chr( (int) $match[ 2 ] ) . pack( 'n' , strlen( $value ) ) . $value ] ;
        }
    }

    usort( $datasets , static fn( array $a , array $b ) :int => $a[ 0 ] <=> $b[ 0 ] ) ;

    return implode( '' , array_column( $datasets , 1 ) ) ;
}
