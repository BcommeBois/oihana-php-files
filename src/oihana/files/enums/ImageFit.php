<?php

namespace oihana\files\enums;

use oihana\reflect\traits\ConstantsTrait;

/**
 * The ways an image is fitted into a box ({@see \oihana\files\images\fitImage()}).
 *
 * - {@see CONTAIN} : the whole image, made smaller until it holds in the box — its proportions kept.
 * - {@see COVER}   : the box filled, the image cut around its center — the proportions of the box.
 *
 * Neither ever makes an image larger.
 *
 * @package oihana\files\enums
 * @author  Marc Alcaraz (ekameleon)
 * @since   1.8.0
 */
class ImageFit
{
    use ConstantsTrait ;

    /**
     * The whole image holds in the box.
     */
    public const string CONTAIN = 'contain' ;

    /**
     * The box is filled, the image cut around its center.
     */
    public const string COVER = 'cover' ;
}
