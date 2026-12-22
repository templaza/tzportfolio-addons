<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension;

defined('_JEXEC') or die;

/**
 * Cleans what the browser sends.
 */
final class SafeContent
{
    /** The most projects in a list */
    public const MAX = 50;

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * The ids of a list such as "7,3,12", in this order.
     *
     * @return  int[]
     */
    public static function ids($value): array
    {
        $ids = preg_split('/\D+/', is_scalar($value) ? (string) $value : '', self::MAX + 1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter(array_map('intval', array_slice($ids, 0, self::MAX)))));
    }
}
