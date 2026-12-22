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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Mail\MailHelper;

/**
 * Cleans the data of a gallery. Everything is plain text.
 */
class SafeContent
{
    /** open: the client can choose, submitted: only look, closed: the link is off */
    public const STATUSES = ['open', 'submitted', 'closed'];

    public const PHOTOS   = 1000;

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
        $value = mb_scrub(self::text($value));
        $value = $lines ? str_replace(["\r\n", "\r"], "\n", $value) : trim((string) preg_replace('/\s+/u', ' ', $value));

        return mb_substr($value, 0, $length);
    }

    /**
     * The name of a file without a path.
     */
    public static function fileName($value): string
    {
        $value = is_scalar($value) ? mb_scrub((string) $value) : '';
        $value = (string) preg_replace('/^.*[\/\\\\]|[\x00-\x1F\x7F<>"|?*:]/u', '', $value);

        return trim(mb_substr($value, 0, 160));
    }

    private static function hex($value, int $length): string
    {
        return is_string($value) && preg_match('/^[a-f0-9]{' . $length . '}$/D', $value) ? $value : '';
    }

    public static function date($value): string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? $m[1] . '-' . $m[2] . '-' . $m[3] : '';
    }

    /**
     * @return  object  title, client, email, message, key, folder, protected, hash, expires, limit, watermark,
     *                  watermark_text, status, submitted (date), reply, fails, locked, photos (list of
     *                  objects with id, name, width, height, chosen, note)
     */
    public static function data($value): object
    {
        $value = self::record($value);
        $email = self::line($value['email'] ?? '', 190);
        $data  = [
            'title'          => self::line($value['title'] ?? '', 160),
            'client'         => self::line($value['client'] ?? '', 160),
            'email'          => MailHelper::isEmailAddress($email) ? $email : '',
            'message'        => self::line($value['message'] ?? '', 5000, true),
            'key'            => self::hex($value['key'] ?? '', 32),
            'folder'         => self::hex($value['folder'] ?? '', 32),
            'protected'      => (int) !empty($value['protected']),
            'hash'           => is_string($value['hash'] ?? null) ? $value['hash'] : '',
            'expires'        => self::date($value['expires'] ?? ''),
            'limit'          => max(0, min(self::PHOTOS, (int) ($value['limit'] ?? 0))),
            'watermark'      => (int) !empty($value['watermark']),
            'watermark_text' => self::line($value['watermark_text'] ?? '', 80),
            'status'         => in_array($value['status'] ?? '', self::STATUSES, true) ? $value['status'] : 'open',
            'submitted'      => self::line($value['submitted'] ?? '', 19),
            'reply'          => self::line($value['reply'] ?? '', 5000, true),
            'fails'          => max(0, (int) ($value['fails'] ?? 0)),
            'locked'         => max(0, (int) ($value['locked'] ?? 0)),
            'photos'         => [],
        ];

        foreach (array_slice(self::record($value['photos'] ?? []), 0, self::PHOTOS) as $photo) {
            $photo = self::record($photo);

            if (self::hex($photo['id'] ?? '', 16)) {
                $data['photos'][] = (object) [
                    'id'     => $photo['id'],
                    'name'   => self::fileName($photo['name'] ?? ''),
                    'width'  => max(1, (int) ($photo['width'] ?? 1)),
                    'height' => max(1, (int) ($photo['height'] ?? 1)),
                    'chosen' => !empty($photo['chosen']),
                    'note'   => self::line($photo['note'] ?? '', 1000, true),
                ];
            }
        }

        return (object) $data;
    }
}
