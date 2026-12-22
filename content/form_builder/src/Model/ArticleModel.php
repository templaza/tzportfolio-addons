<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Form_builder\Site\Model;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Utilities\IpHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnItemModel;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

class ArticleModel extends AddOnItemModel {

    /** Longest value accepted for one field. */
    protected const MAX_LENGTH  = 5000;

    /**
     * The form of the displayed article (decoded add-on data) or null.
     */
    public function getForm()
    {
        $form   = $this -> getAddonData();

        if(!is_object($form) || empty($form -> form_builder_items)
            || (!is_object($form -> form_builder_items) && !is_array($form -> form_builder_items))){
            return null;
        }

        return $form;
    }

    /**
     * The fields of the form, keyed by a safe field name.
     */
    public function getFields($form = null)
    {
        $form   = $form ?: $this -> getForm();
        $fields = array();

        if(!$form){
            return $fields;
        }

        $types  = array('text', 'email', 'phone', 'textarea', 'radio', 'checkbox', 'select', 'date', 'range', 'number');

        foreach($form -> form_builder_items as $item){
            if(!is_object($item)){
                continue;
            }
            $name   = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string) ($item -> field_name ?? ''))));
            $type   = (string) ($item -> type ?? 'text');
            if($name === '' || isset($fields[$name]) || !in_array($type, $types, true)){
                continue;
            }

            $field  = clone $item;
            $field -> field_name    = $name;
            $field -> type          = $type;
            $field -> required      = !empty($item -> field_required) && (int) $item -> field_required == 1;
            $field -> options       = array();

            if(in_array($type, array('radio', 'checkbox', 'select'), true) && !empty($item -> field_options)
                && (is_object($item -> field_options) || is_array($item -> field_options))){
                foreach($item -> field_options as $option){
                    if(is_object($option)){
                        $field -> options[] = (object) array(
                            'value'     => (string) ($option -> opt_value ?? ''),
                            'text'      => (string) ($option -> opt_text ?? ''),
                            'selected'  => !empty($option -> opt_required) && (int) $option -> opt_required == 1,
                        );
                    }
                }
            }

            $fields[$name]  = $field;
        }

        return $fields;
    }

    /**
     * Name of the Joomla captcha plugin to use, or '' for the built-in sum.
     */
    public function getCaptchaPlugin($form = null)
    {
        $form   = $form ?: $this -> getForm();

        if(!$form || empty($form -> enable_captcha) || (int) $form -> enable_captcha != 1){
            return null;
        }

        $map    = array('recaptcha' => 'recaptcha', 'invisible-recaptcha' => 'recaptcha_invisible',
            'recaptcha_invisible' => 'recaptcha_invisible');
        $type   = (string) ($form -> captcha_type ?? 'default');

        if(isset($map[$type])){
            if(PluginHelper::isEnabled('captcha', $map[$type])){
                return $map[$type];
            }
            // The reCAPTCHA plugins are not part of every Joomla version: use the site's own captcha instead
            $default    = (string) Factory::getApplication() -> get('captcha', '');
            if($default && $default != '0' && PluginHelper::isEnabled('captcha', $default)){
                return $default;
            }
        }

        return '';
    }

    /**
     * Numbers of the built-in captcha ("3 + 4 = ?") for this article, kept in the session.
     */
    public function getCaptchaNumbers($renew = false)
    {
        $app    = Factory::getApplication();
        $key    = 'tzportfolio-formbuilder-captcha.' . (int) ($this -> article -> id ?? 0);
        $values = $app -> getUserState($key);

        if($renew || !is_array($values) || count($values) != 2){
            $values = array(random_int(1, 50), random_int(1, 50));
            $app -> setUserState($key, $values);
        }

        return $values;
    }

    /**
     * Is the current request a submission of this article's form?
     */
    public function isSubmitted()
    {
        $input  = Factory::getApplication() -> getInput();

        return $input -> getMethod() == 'POST'
            && $input -> post -> getInt('tzportfolio_form_builder_article') === (int) ($this -> article -> id ?? 0)
            && (int) ($this -> article -> id ?? 0) > 0;
    }

    /**
     * Validate the submitted form and send the e-mail.
     *
     * @return  array  status (success|error), message and, on success, an optional redirect.
     */
    public function submit()
    {
        $app    = Factory::getApplication();
        $input  = $app -> getInput();
        $form   = $this -> getForm();

        try {
            if(!$form || !Session::checkToken()){
                throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'));
            }

            // Captcha
            $captcha    = $this -> getCaptchaPlugin($form);
            if($captcha === ''){
                $numbers    = $this -> getCaptchaNumbers();
                $answer     = $input -> post -> getString('tzportfolio-form-captcha', '');
                // A new sum for the next try, right or wrong
                $this -> getCaptchaNumbers(true);
                if(!preg_match('/^\d{1,4}$/', trim($answer)) || (int) $answer !== $numbers[0] + $numbers[1]){
                    throw new \RuntimeException(Text::_('TZPORTFOLIO_FORMBUILDER_AJAX_ERROR_INVALID_CAPTCHA'));
                }
            }elseif($captcha){
                try {
                    $valid  = Captcha::getInstance($captcha, array('namespace' => 'tzportfolio_form_builder'))
                        -> checkAnswer($input -> post -> getString('tzportfolio_form_builder_captcha', ''));
                } catch (\Throwable $e) {
                    $valid  = false;
                }
                if(!$valid){
                    throw new \RuntimeException(Text::_('TZPORTFOLIO_FORMBUILDER_AJAX_ERROR_INVALID_CAPTCHA'));
                }
            }

            // Only the fields of the form are read, as plain text
            $posted = $input -> post -> get('tzportfolio-form-builder-', array(), 'array');
            $values = array();

            foreach($this -> getFields($form) as $name => $field){
                $value  = $posted[$name] ?? '';

                if($field -> options){
                    $allowed    = array_map(static function($option){ return $option -> value; }, $field -> options);
                    $value      = array_values(array_intersect(array_map('strval', (array) $value), $allowed));
                    $value      = $field -> type == 'checkbox' ? implode(', ', $value) : ($value[0] ?? '');
                }else{
                    $value  = is_scalar($value) ? trim(strip_tags((string) $value)) : '';
                    if($field -> type != 'textarea'){
                        $value  = trim(preg_replace('/[\r\n\t]+/', ' ', $value));
                    }
                }

                if(mb_strlen($value) > self::MAX_LENGTH){
                    $value  = mb_substr($value, 0, self::MAX_LENGTH);
                }
                if($field -> required && $value === ''){
                    throw new \RuntimeException(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED',
                        strip_tags((string) ($field -> field_label ?? $name))));
                }
                if($value !== '' && $field -> type == 'email' && !MailHelper::isEmailAddress($value)){
                    throw new \RuntimeException(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_INVALID',
                        strip_tags((string) ($field -> field_label ?? $name))));
                }

                $values[$name]  = $value;
            }

            $this -> storeLead($form, $values);

            $config     = $app -> getConfig();
            $siteName   = (string) $config -> get('sitename');

            // {{field-name}} in a header or the subject: one line of plain text
            $inline     = static function($template) use ($values, $siteName){
                return trim(preg_replace_callback('/\{\{\s*([a-z0-9_-]+)\s*\}\}/i', static function($match) use ($values, $siteName){
                    $key    = strtolower($match[1]);
                    if($key == 'site-name'){
                        return $siteName;
                    }
                    return isset($values[$key]) ? preg_replace('/[\r\n]+/', ' ', $values[$key]) : '';
                }, (string) $template));
            };

            // {{field-name}} in the body: escaped text
            $body   = preg_replace_callback('/\{\{\s*([a-z0-9_-]+)\s*\}\}/i', static function($match) use ($values, $siteName){
                $key    = strtolower($match[1]);
                $value  = $key == 'site-name' ? $siteName : ($values[$key] ?? '');
                return nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            }, (string) ($form -> email_body ?? ''));

            if(trim(strip_tags($body)) === ''){
                foreach($values as $name => $value){
                    $body   .= '<p><strong>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</strong>: '
                        . nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) . '</p>';
                }
            }

            $body   .= '<p><strong>' . Text::_('TZPORTFOLIO_FORMBUILDER_SENDER_IP') . '</strong>: '
                . htmlspecialchars((string) IpHelper::getIp(), ENT_QUOTES, 'UTF-8') . '</p>';

            $mail   = Factory::getContainer() -> get(MailerFactoryInterface::class) -> createMailer();
            $mail -> setSender(array($config -> get('mailfrom'), $config -> get('fromname')));

            $recipient  = trim((string) ($form -> recipient_email ?? ''));
            $mail -> addRecipient(MailHelper::isEmailAddress($recipient) ? $recipient : $config -> get('mailfrom'));

            // Reply-To, Reply-Name, Cc and Bcc: one e-mail address each, and only when it is a valid one
            $replyTo    = trim((string) ($form -> from_email ?? ''));
            $replyName  = '';

            foreach(preg_split('/\R/', (string) ($form -> email_headers ?? '')) as $header){
                if(strpos($header, ':') === false){
                    continue;
                }
                list($name, $value) = explode(':', $header, 2);
                $name   = strtolower(trim($name));
                $value  = $inline($value);

                if($name == 'reply-name'){
                    $replyName  = MailHelper::cleanLine($value);
                }elseif(in_array($name, array('reply-to', 'cc', 'bcc'), true) && MailHelper::isEmailAddress($value)){
                    if($name == 'reply-to'){
                        $replyTo    = $value;
                    }elseif($name == 'cc'){
                        $mail -> addCc($value);
                    }else{
                        $mail -> addBcc($value);
                    }
                }
            }

            if(MailHelper::isEmailAddress($replyTo)){
                $mail -> addReplyTo($replyTo, $replyName);
            }

            $subject    = MailHelper::cleanSubject($inline($form -> email_subject ?? ''));
            $mail -> setSubject($subject !== '' ? $subject : $siteName);
            $mail -> isHtml(true);
            $mail -> setBody($body);

            try {
                $sent   = $mail -> Send();
            } catch (\Throwable $e) {
                $sent   = false;
            }

            if($sent !== true){
                throw new \RuntimeException(!empty($form -> failed_message) ? strip_tags((string) $form -> failed_message)
                    : Text::_('TZPORTFOLIO_FORMBUILDER_SENT_MAIL_FAILED'));
            }

            $result = array(
                'status'    => 'success',
                'message'   => !empty($form -> success_message) ? strip_tags((string) $form -> success_message)
                    : Text::_('TZPORTFOLIO_FORMBUILDER_SENT_SUCCESSFULLY'),
            );

            // Redirect to a page of this site or to an http(s) address
            $redirect   = trim((string) ($form -> redirect_url ?? ''));
            if(!empty($form -> enable_redirect) && (int) $form -> enable_redirect == 1 && $redirect !== ''
                && (preg_match('#^https?://#i', $redirect) || Uri::isInternal($redirect))){
                $result['redirect'] = $redirect;
            }

            return $result;
        } catch (\RuntimeException $e) {
            $result = array('status' => 'error', 'message' => $e -> getMessage());

            if($form && $this -> getCaptchaPlugin($form) === ''){
                $numbers            = $this -> getCaptchaNumbers();
                $result['captcha']  = $numbers[0] . ' + ' . $numbers[1] . ' = ?';
            }

            return $result;
        }
    }

    /**
     * Keeps the message in the add-on Leads, when it is there: the message is not lost if the e-mail fails.
     */
    protected function storeLead($form, array $values)
    {
        AddonHelper::importPlugin('content', 'leads');

        if(!class_exists(LeadsHelper::class) || !LeadsHelper::addon() || !(int) LeadsHelper::params() -> get('leads_form_builder', 1)){
            return;
        }

        $lead   = array('source' => 'form_builder', 'article' => (string) ($this -> article -> title ?? ''), 'fields' => array());

        foreach($this -> getFields($form) as $name => $field){
            $value  = $values[$name] ?? '';
            $known  = $field -> type == 'phone' ? 'phone' : ($field -> type == 'textarea' ? 'message' : $name);
            $known  = $field -> type == 'email' ? 'email' : $known;

            // "your-name", "full_name"
            $known  = $field -> type == 'text' && preg_match('/(^|[-_])name$/', $name) ? 'name' : $known;

            // The first field of a kind fills the matching column of the list, the rest keep their label
            if(in_array($known, array('name', 'email', 'phone', 'company', 'budget', 'message'), true) && empty($lead[$known])){
                $lead[$known]   = $value;
                continue;
            }

            $label  = trim(strip_tags((string) ($field -> field_label ?? ''))) ?: $name;
            $lead['fields'][$label] = $value;
        }

        LeadsHelper::store($lead, (int) ($this -> article -> id ?? 0));
    }
}
