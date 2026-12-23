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

use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * The request form. It is about one subject: the article of the page, or what another add-on
 * gives, such as the projects of a shortlist.
 */
class FormHelper
{
    /** Requests one visitor can send in an hour */
    private const LIMIT = 5;

    /**
     * The budgets to choose from, one per line in the options.
     *
     * @return  string[]
     */
    public static function budgets(): array
    {
        $lines = preg_split('/\R/', (string) LeadsHelper::params()->get('leads_budgets', ''));

        return array_values(array_unique(array_filter(array_map(static fn($line) => SafeContent::line($line, 160), $lines), 'strlen')));
    }

    /**
     * The inputs of the form: name => 1 (optional) or 2 (required).
     *
     * @return  int[]
     */
    public static function inputs(): array
    {
        $params = LeadsHelper::params();
        $inputs = [
            'name'    => 2,
            'email'   => 2,
            'phone'   => (int) $params->get('leads_phone', 1),
            'company' => (int) $params->get('leads_company', 0),
            'budget'  => self::budgets() ? (int) $params->get('leads_budget', 1) : 0,
            'message' => 2,
        ];

        return array_filter($inputs);
    }

    /**
     * The captcha of the site, or an empty text.
     */
    public static function captcha(): string
    {
        $captcha = (string) Factory::getApplication()->get('captcha', '');

        return (int) LeadsHelper::params()->get('leads_captcha', 1) && $captcha !== '' && $captcha !== '0'
            && PluginHelper::isEnabled('captcha', $captcha) ? $captcha : '';
    }

    /**
     * Whether this request sends the form with this id.
     */
    public static function isSubmitted(string $id): bool
    {
        $input = Factory::getApplication()->getInput();

        return $input->getMethod() === 'POST' && $input->post->getCmd('tz_leads_form', '') === $id;
    }

    /**
     * The HTML of the form, with the CSS and the script it needs.
     *
     * @param   string     $id       The id of the form, for isSubmitted()
     * @param   string     $action   The address of the page
     * @param   object     $subject  title, and optionally hidden: name => value of more inputs
     * @param   ?Registry  $options  leads_display, leads_heading, leads_intro
     */
    public static function render(string $id, string $action, object $subject, ?Registry $options = null): string
    {
        AddonHelper::loadLanguage('leads', 'content');
        self::loadAssets();

        $options = $options ?: LeadsHelper::params();
        $form    = (object) [
            'id'      => $id,
            'action'  => $action,
            'title'   => (string) $subject->title,
            'hidden'  => (array) ($subject->hidden ?? []),
            'dialog'  => $options->get('leads_display', 'button') !== 'form',
            'heading' => SafeContent::text($options->get('leads_heading')) ?: Text::_('PLG_CONTENT_LEADS_HEADING'),
            'intro'   => SafeContent::text($options->get('leads_intro')),
            'consent' => SafeContent::text($options->get('leads_consent')),
            'inputs'  => self::inputs(),
            'budgets' => self::budgets(),
            'captcha' => self::captcha(),
        ];

        ob_start();
        require COM_TZ_PORTFOLIO_ADDON_PATH . '/content/leads/tmpl/form.php';

        return trim((string) ob_get_clean());
    }

    /**
     * Stores a sent form and answers: JSON for the script, a message and the page again without it.
     *
     * @param   string  $action   The address of the page
     * @param   object  $subject  title, and optionally id and created_by (the article), source, fields (label => value)
     */
    public static function answer(string $action, object $subject): void
    {
        $app = Factory::getApplication();
        AddonHelper::loadLanguage('leads', 'content');

        try {
            $message = self::receive($subject);
            $success = true;
        } catch (\RuntimeException $e) {
            $message = $e->getMessage();
            $success = false;
        }

        if ($app->getInput()->server->getString('HTTP_X_REQUESTED_WITH') === 'XMLHttpRequest') {
            $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $app->setHeader('Cache-Control', 'no-store', true);
            $app->sendHeaders();
            echo json_encode(['success' => $success, 'message' => $message]);
            $app->close();
        }

        $app->enqueueMessage($message, $success ? 'success' : 'error');
        $app->redirect($action);
    }

    /**
     * Checks and stores the request.
     *
     * @return  string  The message for the visitor
     *
     * @throws  \RuntimeException  With a message for the visitor
     */
    private static function receive(object $subject): string
    {
        $app    = Factory::getApplication();
        $post   = $app->getInput()->post;
        $inputs = self::inputs();
        $thanks = Text::_('PLG_CONTENT_LEADS_THANKS');

        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'));
        }

        // People do not see this input, robots fill it in
        if (trim($post->getString('tz_leads_website', '')) !== '') {
            return $thanks;
        }

        $session = $app->getSession();
        $sent    = array_filter((array) $session->get('tz_portfolio.leads', []), static fn($time) => $time > time() - 3600);

        if (count($sent) >= self::LIMIT) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_LIMIT'));
        }

        $posted = $post->get('tz_leads', [], 'array');
        $data   = SafeContent::data(array_intersect_key($posted, $inputs));

        if (!in_array($data->budget, self::budgets(), true)) {
            $data->budget = '';
        }

        foreach ($inputs as $name => $state) {
            if ($state === 2 && $data->$name === '') {
                throw new \RuntimeException(Text::sprintf('PLG_CONTENT_LEADS_ERROR_FIELD', Text::_('PLG_CONTENT_LEADS_' . strtoupper($name) . '_LABEL')));
            }
        }

        if (trim((string) LeadsHelper::params()->get('leads_consent', '')) !== '') {
            if (empty($posted['consent'])) {
                throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_CONSENT'));
            }

            $data->consent = true;
        }

        if ($captcha = self::captcha()) {
            try {
                $valid = Captcha::getInstance($captcha, ['namespace' => 'tz_leads'])->checkAnswer($post->getString('tz_leads_captcha', ''));
            } catch (\Throwable $e) {
                $valid = false;
            }

            if (!$valid) {
                throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_CAPTCHA'));
            }
        }

        $data->article = SafeContent::line($subject->title ?? '', 255);
        $data->source  = (string) ($subject->source ?? 'leads');
        $data->fields  = (array) ($subject->fields ?? []);
        $id            = LeadsHelper::store((array) $data, (int) ($subject->id ?? 0));

        if (!$id) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_SAVE'));
        }

        $sent[] = time();
        $session->set('tz_portfolio.leads', array_values($sent));
        LeadsHelper::notify($id, $data, $subject);

        return $thanks;
    }

    private static function loadAssets(): void
    {
        $wa   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $name = 'tzportfolio.content.leads';
        $base = TZ_PortfolioUri::root() . '/add-ons/content/leads/';

        if (!$wa->assetExists('style', $name)) {
            $wa->registerStyle($name, $base . 'css/style.css', ['version' => 'auto']);
            $wa->registerScript($name, $base . 'js/leads.js', ['version' => 'auto'], ['defer' => true]);
        }

        $wa->useStyle($name)->useScript($name);
        Text::script('PLG_CONTENT_LEADS_ERROR_SEND');
        Text::script('JCLOSE');
    }
}
