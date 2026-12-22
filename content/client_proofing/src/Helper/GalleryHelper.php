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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class GalleryHelper
{
    public const ELEMENT = 'gallery';

    /** Wrong passwords before the gallery is locked, and for how many seconds */
    private const TRIES = 10;
    private const PAUSE = 900;

    /**
     * The published add-on, or null.
     */
    public static function addon(): ?object
    {
        $addon = AddonHelper::getPlugin('content', 'client_proofing');

        return is_object($addon) && !empty($addon->id) ? $addon : null;
    }

    public static function params(): Registry
    {
        return new Registry(self::addon()->params ?? null);
    }

    private static function database(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * The gallery with its id and created_by, or null.
     *
     * @param   integer  $id    The gallery
     * @param   boolean  $lock  Keep other requests from changing it until the transaction ends
     */
    public static function load(int $id, bool $lock = false): ?object
    {
        if ($id < 1 || !$addon = self::addon()) {
            return null;
        }

        $db    = self::database();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'value', 'created_by']))
            ->from($db->quoteName('#__tz_portfolio_addon_data'))
            ->where('id = ' . $id)
            ->where('extension_id = ' . (int) $addon->id)
            ->where('element = ' . $db->quote(self::ELEMENT));
        $row   = $db->setQuery($query . ($lock ? ' FOR UPDATE' : ''))->loadObject();

        if (!$row) {
            return null;
        }

        $gallery             = SafeContent::data($row->value);
        $gallery->id         = (int) $row->id;
        $gallery->created_by = (int) $row->created_by;

        return $gallery;
    }

    /**
     * Changes a gallery. The client and the owner can both write at the same time, so the gallery is
     * read again inside a transaction.
     *
     * @param   integer   $id      The gallery
     * @param   callable  $change  Gets the gallery, may throw to leave everything as it was
     *
     * @return  object  The gallery after the change
     */
    public static function change(int $id, callable $change): object
    {
        $db = self::database();
        $db->transactionStart();

        try {
            if (!$gallery = self::load($id, true)) {
                throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_LINK'));
            }

            $change($gallery);
            $row = (object) ['id' => $gallery->id, 'value' => self::encode($gallery), 'modified' => Factory::getDate()->toSql()];
            $db->updateObject('#__tz_portfolio_addon_data', $row, 'id');
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return $gallery;
    }

    public static function encode($gallery): string
    {
        return json_encode(SafeContent::data($gallery), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * An address of the page of a gallery.
     *
     * @param   object   $gallery  The gallery
     * @param   string   $task     show, photo, save, ping, open
     * @param   boolean  $full     With the domain
     */
    public static function url(object $gallery, string $task = 'show', bool $full = false): string
    {
        return ($full ? Uri::root() : Uri::root(true) . '/') . 'index.php?option=com_tz_portfolio&view=addon&addon_id=' . (int) self::addon()->id
            . '&addon_task=gallery.' . $task . '&id=' . (int) $gallery->id . '&key=' . $gallery->key;
    }

    public static function isExpired(object $gallery): bool
    {
        return $gallery->expires !== '' && HTMLHelper::_('date', 'now', 'Y-m-d') > $gallery->expires;
    }

    /**
     * @return  object[]  The chosen photos
     */
    public static function chosen(object $gallery): array
    {
        return array_values(array_filter($gallery->photos, static fn($photo) => $photo->chosen));
    }

    public static function photo(object $gallery, string $id): ?object
    {
        foreach ($gallery->photos as $photo) {
            if ($photo->id === $id) {
                return $photo;
            }
        }

        return null;
    }

    /**
     * What the visitor of this session may see: '' for the photos, or password, expired, closed.
     */
    public static function gate(object $gallery): string
    {
        if ($gallery->status === 'closed') {
            return 'closed';
        }

        if (self::isExpired($gallery)) {
            return 'expired';
        }

        // The mark belongs to one password, so a new password asks everybody again
        return $gallery->protected && !hash_equals(self::mark($gallery), (string) Factory::getApplication()->getSession()->get('tz_portfolio.proofing.' . $gallery->id, ''))
            ? 'password' : '';
    }

    private static function mark(object $gallery): string
    {
        return hash('sha256', $gallery->key . $gallery->hash);
    }

    /**
     * Checks the password of the visitor.
     *
     * @throws  \RuntimeException  With a message for the visitor
     */
    public static function unlock(object $gallery, string $password): void
    {
        if ($gallery->locked > time()) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_TRIES'));
        }

        if ($gallery->hash === '' || !password_verify($password, $gallery->hash)) {
            self::change($gallery->id, static function ($gallery) {
                if (++$gallery->fails >= self::TRIES) {
                    $gallery->fails  = 0;
                    $gallery->locked = time() + self::PAUSE;
                }
            });

            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_PASSWORD'));
        }

        if ($gallery->fails) {
            self::change($gallery->id, static function ($gallery) {
                $gallery->fails = 0;
            });
        }

        Factory::getApplication()->getSession()->set('tz_portfolio.proofing.' . $gallery->id, self::mark($gallery));
    }

    /**
     * Tells the owner about the selection. It is already stored, so a failed mail is only logged.
     */
    public static function notify(object $gallery): void
    {
        $params = self::params();
        $app    = Factory::getApplication();
        $to     = [];

        switch ($params->get('proofing_mail', 'author')) {
            case 'none':
                return;
            case 'custom':
                $to = array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $params->get('proofing_mail_to'))), [MailHelper::class, 'isEmailAddress']);
                break;
            case 'author':
                $owner = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($gallery->created_by);
                $to    = $owner->id && !$owner->block ? [$owner->email] : [];
        }

        $to     = $to ?: [(string) $app->get('mailfrom')];
        $photos = self::chosen($gallery);
        $rows   = array_map(static fn($photo) => $photo->name . ($photo->note !== '' ? ' - ' . str_replace("\n", ' ', $photo->note) : ''), $photos);
        $notes  = array_filter($gallery->photos, static fn($photo) => !$photo->chosen && $photo->note !== '');
        $body   = Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_MAIL_BODY', $gallery->client ?: Text::_('PLG_CONTENT_CLIENT_PROOFING_CLIENT_LABEL'), count($photos), $gallery->title) . "\n\n"
            . ($gallery->reply !== '' ? $gallery->reply . "\n\n" : '') . implode("\n", $rows) . "\n\n";

        if ($notes) {
            $body .= Text::_('PLG_CONTENT_CLIENT_PROOFING_MAIL_NOTES') . "\n"
                . implode("\n", array_map(static fn($photo) => $photo->name . ' - ' . str_replace("\n", ' ', $photo->note), $notes)) . "\n\n";
        }

        $body .= Text::_('PLG_CONTENT_CLIENT_PROOFING_MAIL_MANAGE') . "\n" . Uri::root()
            . 'administrator/index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) self::addon()->id . '&addon_view=gallery&layout=edit&return=galleries&id=' . $gallery->id;

        try {
            $mail = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mail->setSender([$app->get('mailfrom'), $app->get('fromname')]);
            $mail->addRecipient(array_values($to));

            if ($gallery->email !== '') {
                $mail->addReplyTo($gallery->email, MailHelper::cleanLine($gallery->client));
            }

            $mail->setSubject(MailHelper::cleanSubject(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_MAIL_SUBJECT', $gallery->title, count($photos))));
            $mail->isHtml(false);
            $mail->setBody($body);

            if ($mail->Send() !== true) {
                throw new \RuntimeException('not sent');
            }
        } catch (\Throwable $e) {
            Log::add('Client Proofing: the mail about gallery ' . $gallery->id . ' failed. ' . $e->getMessage(), Log::WARNING, 'tz_portfolio');
        }
    }
}
