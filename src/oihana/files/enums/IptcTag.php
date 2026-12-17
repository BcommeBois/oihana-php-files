<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The IPTC tags a photo is read for, as `iptcparse()` names them : `<record>#<dataset>`.
 *
 * Ex: IptcTag::CAPTION -> '2#120'
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class IptcTag
{
    use ConstantsTrait ;

    /**
     * The author (By-line).
     */
    public const string BY_LINE = '2#080' ;

    /**
     * The caption, the description of the photo.
     */
    public const string CAPTION = '2#120' ;

    /**
     * The character set of the texts that follow : {@see self::UTF8} announces UTF-8.
     */
    public const string CODED_CHARACTER_SET = '1#090' ;

    /**
     * The copyright notice.
     */
    public const string COPYRIGHT_NOTICE = '2#116' ;

    /**
     * The keywords, one per value.
     */
    public const string KEYWORDS = '2#025' ;

    /**
     * The value of {@see self::CODED_CHARACTER_SET} that announces UTF-8 (ISO 2022 : ESC % G).
     */
    public const string UTF8 = "\x1B%G" ;
}
