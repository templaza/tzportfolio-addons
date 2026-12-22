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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnItemModel;

/**
 * The request form of an article.
 */
class ArticleModel extends AddOnItemModel
{
    /** Requests one visitor can send in an hour */
    private const LIMIT = 5;

    /**
     * The budgets to choose from, one per line in the options.
     *
     * @return  string[]
     */
    public function getBudgets(): array
    {
        $lines = preg_split('/\R/', (string) LeadsHelper::params()->get('leads_budgets', ''));

        return array_values(array_unique(array_filter(array_map(static fn($line) => SafeContent::line($line, 160), $lines), 'strlen')));
    }

    /**
     * The inputs of the form: name => 1 (optional) or 2 (required).
     *
     * @return  int[]
     */
    public function getInputs(): array
    {
        $params = LeadsHelper::params();
        $inputs = [
            'name'    => 2,
            'email'   => 2,
            'phone'   => (int) $params->get('leads_phone', 1),
            'company' => (int) $params->get('leads_company', 0),
            'budget'  => $this->getBudgets() ? (int) $params->get('leads_budget', 1) : 0,
            'message' => 2,
        ];

        return array_filter($inputs);
    }

    /**
     * The captcha of the site, or an empty text.
     */
    public function getCaptcha(): string
    {
        $captcha = (string) Factory::getApplication()->get('captcha', '');

        return (int) LeadsHelper::params()->get('leads_captcha', 1) && $captcha !== '' && $captcha !== '0'
            && PluginHelper::isEnabled('captcha', $captcha) ? $captcha : '';
    }

    /**
     * Whether this request sends the form of this article.
     */
    public function isSubmitted(): bool
    {
        $input   = Factory::getApplication()->getInput();
        $article = (int) ($this->getItem()->id ?? 0);

        return $article > 0 && $input->getMethod() === 'POST' && $input->post->getInt('tz_leads_article') === $article;
    }

    /**
     * Checks and stores the request.
     *
     * @return  string  The message for the visitor
     *
     * @throws  \RuntimeException  With a message for the visitor
     */
    public function submit(): string
    {
        $app     = Factory::getApplication();
        $post    = $app->getInput()->post;
        $article = $this->getItem();
        $thanks  = Text::_('PLG_CONTENT_LEADS_THANKS');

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
        $data   = SafeContent::data(array_intersect_key($posted, $this->getInputs()));

        if (!in_array($data->budget, $this->getBudgets(), true)) {
            $data->budget = '';
        }

        foreach ($this->getInputs() as $name => $state) {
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

        if ($captcha = $this->getCaptcha()) {
            try {
                $valid = Captcha::getInstance($captcha, ['namespace' => 'tz_leads'])->checkAnswer($post->getString('tz_leads_captcha', ''));
            } catch (\Throwable $e) {
                $valid = false;
            }

            if (!$valid) {
                throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_CAPTCHA'));
            }
        }

        $data->article = SafeContent::line($article->title ?? '', 255);
        $id            = LeadsHelper::store((array) $data, (int) $article->id);

        if (!$id) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_LEADS_ERROR_SAVE'));
        }

        $sent[] = time();
        $session->set('tz_portfolio.leads', array_values($sent));
        LeadsHelper::notify($id, $data, $article);

        return $thanks;
    }
}
