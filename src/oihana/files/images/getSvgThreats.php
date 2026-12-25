<?php

namespace oihana\files\images ;

use DOMAttr ;
use DOMDocument ;
use DOMElement ;
use DOMProcessingInstruction ;
use DOMXPath ;
use LibXMLError ;

use oihana\files\enums\SvgThreat ;

/**
 * Tells what makes a SVG unsafe to keep or to show : the code it carries, and what it loads from elsewhere.
 *
 * A SVG is a text a browser may run. Shown in an `<img>` it runs nothing ; opened alone, or written into a page, it does.
 * The function reads the file as a browser does — with a XML parser, so a script written in UTF-16, a `javascript:` spelt
 * with character references and a code hidden in an entity are all seen — and gives every reason found, each once :
 *
 * - {@see SvgThreat::UNREADABLE} : the file is missing, is not well-formed XML, or its root is not the `svg` of SVG.
 *   Nothing else is looked for.
 * - {@see SvgThreat::DOCTYPE} : a `DOCTYPE` that declares something. The plain line a drawing program writes is taken.
 * - {@see SvgThreat::PROCESSING_INSTRUCTION} : a processing instruction, such as `<?xml-stylesheet ?>`.
 * - {@see SvgThreat::SCRIPT} : an element `script`, `handler` or `listener`, in any namespace.
 * - {@see SvgThreat::EVENT} : an attribute whose name starts with `on`.
 * - {@see SvgThreat::FOREIGN_CONTENT} : `foreignObject`, any element of HTML, `iframe`, `embed`, `object`, `audio`, `video`.
 * - {@see SvgThreat::SCRIPT_ADDRESS} : `javascript:`, `vbscript:` or a page in a `data:`, in any attribute or style ;
 *   an animation that changes `href` or an event.
 * - {@see SvgThreat::EXTERNAL_REFERENCE} : an address that leaves the file, in `href`, `src`, `xml:base`, `url(…)`,
 *   `image-set(…)` or `@import`. An address that starts with `#` stays in the file ; so does a PNG, a JPEG, a GIF or a WebP
 *   written in the `href` of an `image`.
 *
 * It is a refusal, not a cleaning : the file is never changed. It does not tell a SVG that is only heavy to draw.
 *
 * The file is read whole, in memory : a caller who does not trust its size checks it first. No address is opened, and no
 * other file is read. The function never throws.
 *
 * ```php
 * use oihana\files\enums\SvgThreat ;
 *
 * use function oihana\files\images\getSvgThreats ;
 *
 * getSvgThreats( '/var/uploads/arrow.svg'   ) ; // [] : shapes and colours only
 * getSvgThreats( '/var/uploads/trapped.svg' ) ; // [ SvgThreat::EVENT , SvgThreat::EXTERNAL_REFERENCE ]
 * getSvgThreats( '/var/uploads/photo.png'   ) ; // [ SvgThreat::UNREADABLE ]
 * ```
 *
 * @param string $file The path of the file.
 *
 * @return list<string> The reasons, values of {@see SvgThreat} in alphabetical order ; none when the SVG is safe.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @see https://www.w3.org/TR/SVG2/
 */
function getSvgThreats( string $file ) :array
{
    $content = is_file( $file ) ? (string) @file_get_contents( $file ) : '' ;

    if ( $content === '' )
    {
        return [ SvgThreat::UNREADABLE ] ;
    }

    // No network, no entity put in place of its name, no outside DTD : what a browser reads, and nothing more.
    $internal = libxml_use_internal_errors( true ) ;

    libxml_clear_errors() ;

    $document = new DOMDocument() ;
    $loaded   = $document->loadXML( $content , LIBXML_NONET ) ;
    $broken   = array_any( libxml_get_errors() , static fn( LibXMLError $error ) :bool => $error->level >= LIBXML_ERR_ERROR ) ;

    libxml_clear_errors() ;
    libxml_use_internal_errors( $internal ) ;

    $root = $loaded ? $document->documentElement : null ;

    if ( $broken || $root === null || $root->localName !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg' )
    {
        return [ SvgThreat::UNREADABLE ] ;
    }

    $found = [] ;

    if ( $document->doctype?->internalSubset !== null )
    {
        $found[ SvgThreat::DOCTYPE ] = true ;
    }

    // Tells the reasons a text of CSS gives : a sheet, a `style`, or the value of an attribute a browser reads as CSS.
    $css = static function( string $text , bool $sheet ) use ( &$found ) :void
    {
        // An escape spells a letter : `u\72l(` is `url(`. A letter outside ASCII spells no word looked for.
        $text = (string) preg_replace_callback
        (
            '~\\\\(?:([0-9a-f]{1,6})[ \t\r\n\f]?|(.))~is' ,
            static fn( array $match ) :string => ( $match[ 2 ] ?? '' ) !== '' ? $match[ 2 ] : ( hexdec( $match[ 1 ] ) < 128 ? chr( (int) hexdec( $match[ 1 ] ) ) : '?' ) ,
            $text
        ) ;

        $text = strtolower( $text ) ;

        if ( str_contains( $text , 'image-set(' ) || ( $sheet && str_contains( $text , '@import' ) ) )
        {
            $found[ SvgThreat::EXTERNAL_REFERENCE ] = true ;
        }

        if ( str_contains( $text , 'expression(' ) || str_contains( $text , '-moz-binding' ) )
        {
            $found[ SvgThreat::SCRIPT_ADDRESS ] = true ;
        }

        if ( preg_match_all( '~url\(\s*["\']?\s*([^"\')\s]*)~' , $text , $targets ) > 0 )
        {
            foreach ( $targets[ 1 ] as $target )
            {
                if ( !str_starts_with( $target , '#' ) )
                {
                    $found[ SvgThreat::EXTERNAL_REFERENCE ] = true ;
                }
            }
        }
    } ;

    // Tells whether a text names an address that runs code. A browser skips the spaces, tabs and line ends of an address.
    $runs = static function( string $text ) :bool
    {
        $text = strtolower( (string) preg_replace( '~[\x00-\x20]+~' , '' , $text ) ) ;

        return str_contains( $text , 'javascript:' )
            || str_contains( $text , 'vbscript:' )
            || str_contains( $text , 'data:text/html' )
            || str_contains( $text , 'data:application/xhtml' ) ;
    } ;

    $nodes = new DOMXPath( $document )->query( '//* | //@* | //processing-instruction()' ) ;

    foreach ( $nodes === false ? [] : $nodes as $node )
    {
        if ( $node instanceof DOMProcessingInstruction )
        {
            $found[ SvgThreat::PROCESSING_INSTRUCTION ] = true ;

            continue ;
        }

        if ( $node instanceof DOMElement )
        {
            $name  = strtolower( (string) $node->localName ) ;
            $html  = $node->namespaceURI === 'http://www.w3.org/1999/xhtml' ;
            $drawn = $node->namespaceURI === 'http://www.w3.org/2000/svg' || $node->namespaceURI === null ;

            if ( in_array( $name , [ 'script' , 'handler' , 'listener' ] , true ) )
            {
                $found[ SvgThreat::SCRIPT ] = true ;
            }

            if ( $html || ( $drawn && in_array( $name , [ 'foreignobject' , 'iframe' , 'embed' , 'object' , 'audio' , 'video' ] , true ) ) )
            {
                $found[ SvgThreat::FOREIGN_CONTENT ] = true ;
            }

            if ( $name === 'style' )
            {
                $css( $node->textContent , true ) ;

                if ( $runs( $node->textContent ) )
                {
                    $found[ SvgThreat::SCRIPT_ADDRESS ] = true ;
                }
            }

            // An animation writes the attribute it names : the address it gives is never the one read in the file.
            if ( in_array( $name , [ 'animate' , 'set' , 'animatetransform' , 'animatemotion' ] , true ) )
            {
                $animated = strtolower( trim( $node->getAttribute( 'attributeName' ) ) ) ;

                if ( $animated === 'href' || str_ends_with( $animated , ':href' ) || str_starts_with( $animated , 'on' ) )
                {
                    $found[ SvgThreat::SCRIPT_ADDRESS ] = true ;
                }
            }

            continue ;
        }

        if ( !$node instanceof DOMAttr )
        {
            continue ;
        }

        $name  = strtolower( (string) $node->localName ) ;
        $value = $node->value ;

        if ( $node->namespaceURI === null && str_starts_with( $name , 'on' ) )
        {
            $found[ SvgThreat::EVENT ] = true ;
        }

        if ( $runs( $value ) )
        {
            $found[ SvgThreat::SCRIPT_ADDRESS ] = true ;

            continue ;
        }

        if ( $name === 'base' && $node->namespaceURI === 'http://www.w3.org/XML/1998/namespace' )
        {
            $found[ SvgThreat::EXTERNAL_REFERENCE ] = true ;

            continue ;
        }

        if ( $name === 'href' || $name === 'src' )
        {
            $target = trim( $value ) ;
            $owner  = strtolower( (string) $node->ownerElement?->localName ) ;
            $pixels = in_array( $owner , [ 'image' , 'feimage' ] , true )
                   && preg_match( '~^data:image/(?:png|jpeg|gif|webp);base64,~i' , $target ) === 1 ;

            if ( $target !== '' && !str_starts_with( $target , '#' ) && !$pixels )
            {
                $found[ SvgThreat::EXTERNAL_REFERENCE ] = true ;
            }

            continue ;
        }

        if ( $name === 'style' || str_contains( $value , '(' ) )
        {
            $css( $value , $name === 'style' ) ;
        }
    }

    $threats = array_keys( $found ) ;

    sort( $threats ) ;

    return $threats ;
}
