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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Mail\MailHelper;

/**
 * Cleans the data of a lead. Everything is plain text.
 */
class SafeContent
{
    public const STATUSES = ['new', 'contacted', 'quoted', 'won', 'lost'];

    public const TEXTS    = ['name' => 120, 'email' => 190, 'phone' => 60, 'company' => 160, 'budget' => 160, 'message' => 5000];

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function text($value): string
    {
        return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
    }

    /**
     * The stored record or the posted form as an array.
     */
    private static function record($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        } elseif (is_object($value)) {
            $value = json_decode((string) json_encode($value), true);
        }

        return is_array($value) ? $value : [];
    }

    /**
     * Text without tags and of a limited length. One line, unless it is a message or a note.
     */
    public static function line($value, int $length, bool $lines = false): string
    {
        $value = self::text($value);
        $value = $lines ? str_replace(["\r\n", "\r"], "\n", $value) : trim((string) preg_replace('/\s+/u', ' ', $value));

        return mb_substr($value, 0, $length);
    }

    /**
     * @return  object  name, email, phone, company, budget, message, fields (label => value), article (title),
     *                  source (leads, form_builder, …), consent, status, note
     */
    public static function data($value): object
    {
        $value = self::record($value);
        $data  = [];

        foreach (self::TEXTS as $key => $length) {
            $data[$key] = self::line($value[$key] ?? '', $length, $key === 'message');
        }

        if ($data['email'] !== '' && !MailHelper::isEmailAddress($data['email'])) {
            $data['email'] = '';
        }

        $data['fields'] = [];

        foreach (array_slice(self::record($value['fields'] ?? []), 0, 60, true) as $label => $text) {
            $label = self::line((string) $label, 160);
            $text  = self::line($text, 5000, true);

            if ($label !== '' && $text !== '') {
                $data['fields'][$label] = $text;
            }
        }

        $data['article'] = self::line($value['article'] ?? '', 255);
        $data['source']  = preg_replace('/[^a-z_]/', '', self::text($value['source'] ?? '')) ?: 'leads';
        $data['consent'] = !empty($value['consent']);
        $data['status']  = in_array($value['status'] ?? '', self::STATUSES, true) ? $value['status'] : 'new';
        $data['note']    = self::line($value['note'] ?? '', 10000, true);

        return (object) $data;
    }
}
