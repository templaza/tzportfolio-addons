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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Stores leads. Other add-ons may use it too:
 * AddonHelper::importPlugin('content', 'leads'), then LeadsHelper::store([...]) if the class exists.
 * FormHelper shows and receives the request form about something else than an article.
 */
class LeadsHelper
{
    public const ELEMENT = 'lead';

    /**
     * The published add-on, or null.
     */
    public static function addon(): ?object
    {
        $addon = AddonHelper::getPlugin('content', 'leads');

        return is_object($addon) && !empty($addon->id) ? $addon : null;
    }

    public static function params(): Registry
    {
        return new Registry(self::addon()->params ?? null);
    }

    /**
     * Stores a lead.
     *
     * @param   array    $value    See SafeContent::data()
     * @param   integer  $article  The article it is about
     *
     * @return  integer  The id of the lead, 0 when it was not stored
     */
    public static function store(array $value, int $article = 0): int
    {
        if (!$addon = self::addon()) {
            return 0;
        }

        $data         = SafeContent::data($value);
        $data->status = 'new';
        $data->note   = '';
        $row          = (object) [
            'extension_id' => (int) $addon->id,
            'element'      => self::ELEMENT,
            'content_id'   => $article,
            'published'    => 1,
            'value'        => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created'      => Factory::getDate()->toSql(),
            'created_by'   => (int) Factory::getApplication()->getIdentity()->id,
        ];

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $db->insertObject('#__tz_portfolio_addon_data', $row, 'id');
        } catch (\RuntimeException $e) {
            Log::add('Leads: ' . $e->getMessage(), Log::ERROR, 'tz_portfolio');

            return 0;
        }

        return (int) $row->id;
    }

    /**
     * Tells the owner about a new lead. The lead is already stored, so a failed mail is only logged.
     *
     * @param   integer  $id       The lead
     * @param   object   $data     See SafeContent::data()
     * @param   object   $article  What it is about: the article, or the subject of another add-on
     */
    public static function notify(int $id, object $data, object $article): void
    {
        $params = self::params();
        $app    = Factory::getApplication();
        $to     = [];

        switch ($params->get('leads_mail', 'site')) {
            case 'none':
                return;
            case 'custom':
                $to = array_filter(array_map('trim', preg_split('/[,;\s]+/', (string) $params->get('leads_mail_to'))), [MailHelper::class, 'isEmailAddress']);
                break;
            case 'author':
                $author = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById((int) ($article->created_by ?? 0));
                $to     = $author->id && !$author->block ? [$author->email] : [];
        }

        $to   = $to ?: [(string) $app->get('mailfrom')];
        $rows = [];

        foreach (array_keys(SafeContent::TEXTS) as $key) {
            if ($data->$key !== '') {
                $rows[] = Text::_('PLG_CONTENT_LEADS_' . strtoupper($key) . '_LABEL') . ': ' . ($key === 'message' ? "\n" : '') . $data->$key;
            }
        }

        foreach ($data->fields as $label => $text) {
            $rows[] = $label . ': ' . (str_contains($text, "\n") ? "\n" : '') . $text;
        }

        $body = Text::sprintf('PLG_CONTENT_LEADS_MAIL_BODY', $data->article) . "\n\n" . implode("\n", $rows) . "\n\n"
            . Text::_('PLG_CONTENT_LEADS_MAIL_MANAGE') . "\n" . Uri::root()
            . 'administrator/index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) self::addon()->id . '&addon_view=lead&layout=edit&id=' . $id;

        try {
            $mail = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mail->setSender([$app->get('mailfrom'), $app->get('fromname')]);
            $mail->addRecipient(array_values($to));
            $mail->addReplyTo($data->email, MailHelper::cleanLine($data->name));
            $mail->setSubject(MailHelper::cleanSubject(Text::sprintf('PLG_CONTENT_LEADS_MAIL_SUBJECT', $data->article, $data->name)));
            $mail->isHtml(false);
            $mail->setBody($body);

            if ($mail->Send() !== true) {
                throw new \RuntimeException('not sent');
            }
        } catch (\Throwable $e) {
            Log::add('Leads: the mail about lead ' . $id . ' failed. ' . $e->getMessage(), Log::WARNING, 'tz_portfolio');
        }
    }
}
