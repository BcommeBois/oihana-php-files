<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * What a track of an MP4 or of a WebM holds ({@see \oihana\files\tracks\readMp4Tracks()},
 * {@see \oihana\files\tracks\readWebmTracks()}).
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class TrackType
{
    use ConstantsTrait ;

    /**
     * Sound.
     */
    public const string AUDIO = 'audio' ;

    /**
     * Neither sound nor pictures : subtitles, chapters, a time code.
     */
    public const string OTHER = 'other' ;

    /**
     * Pictures.
     */
    public const string VIDEO = 'video' ;
}
