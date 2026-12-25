<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * What makes a SVG unsafe to keep or to show ({@see \oihana\files\images\getSvgThreats()}).
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class SvgThreat
{
    use ConstantsTrait ;

    /**
     * A `DOCTYPE` that declares something : an entity hides code from whoever reads the text of the file.
     */
    public const string DOCTYPE = 'doctype' ;

    /**
     * An attribute that runs code when something happens : `onload`, `onclick`, `onbegin`.
     */
    public const string EVENT = 'event' ;

    /**
     * An address that leaves the file : in `href`, `src`, `xml:base`, `url(…)`, `@import`.
     */
    public const string EXTERNAL_REFERENCE = 'externalReference' ;

    /**
     * A page inside the image : `foreignObject`, an element of HTML, `iframe`, `embed`, `object`.
     */
    public const string FOREIGN_CONTENT = 'foreignContent' ;

    /**
     * A processing instruction, such as `<?xml-stylesheet ?>` : it loads a sheet from elsewhere.
     */
    public const string PROCESSING_INSTRUCTION = 'processingInstruction' ;

    /**
     * An element `script`, in any namespace.
     */
    public const string SCRIPT = 'script' ;

    /**
     * An address that runs code, such as `javascript:` — or an animation that changes an address.
     */
    public const string SCRIPT_ADDRESS = 'scriptAddress' ;

    /**
     * Not a SVG a browser shows : the file is missing, is not well-formed XML, or its root is not the `svg` of SVG.
     */
    public const string UNREADABLE = 'unreadable' ;
}
