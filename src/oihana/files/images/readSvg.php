<?php

namespace oihana\files\images ;

use DOMDocument ;
use LibXMLError ;

/**
 * Reads a SVG as a browser reads it : a document, or `null` when the file is not a SVG.
 *
 * The file is read with a XML parser, so its encoding, its character references and its entities are those a browser sees.
 * No address is opened, no other file is read, and no entity is put in place of its name.
 *
 * It says nothing of what the SVG holds : {@see getSvgThreats()} tells whether it is safe, {@see getSvgDimensions()} how
 * large it is drawn.
 *
 * The file is read whole, in memory : a caller who does not trust its size checks it first. The function never throws, and
 * leaves the errors of `libxml` of its caller as they were set.
 *
 * ```php
 * use function oihana\files\images\readSvg ;
 *
 * readSvg( '/var/uploads/arrow.svg' )?->documentElement?->getAttribute( 'viewBox' ) ; // '0 0 24 24'
 *
 * readSvg( '/var/uploads/photo.png' ) ; // null : not a SVG
 * ```
 *
 * @param string $file The path of the file.
 *
 * @return DOMDocument|null The document, whose root is the `svg` of SVG ; `null` when the file is missing, is not well-formed
 *                          XML, or has another root.
 *
 * @package oihana\files\images
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 *
 * @see https://www.w3.org/TR/SVG2/
 */
function readSvg( string $file ) :?DOMDocument
{
    $content = is_file( $file ) ? (string) @file_get_contents( $file ) : '' ;

    if ( $content === '' )
    {
        return null ;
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

    return $broken || $root === null || $root->localName !== 'svg' || $root->namespaceURI !== 'http://www.w3.org/2000/svg' ? null : $document ;
}
