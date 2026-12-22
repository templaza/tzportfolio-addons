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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * The "Request a quote" form of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $article;
    protected $action  = '';
    protected $dialog  = true;
    protected $heading = '';
    protected $intro   = '';
    protected $consent = '';
    protected $inputs  = [];
    protected $budgets = [];
    protected $captcha = '';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();
        $options = LeadsHelper::params();

        if ($params = $model->getState('params')) {
            $options->merge($params);
        }

        if (!$article || empty($article->id) || !LeadsHelper::addon() || !(int) $options->get('leads_show', 1)) {
            return;
        }

        $this->action = Route::_(RouteHelper::getArticleRoute($article->slug ?? $article->id, $article->catid ?? 0, $article->language ?? 0), false);

        if ($model->isSubmitted()) {
            $this->answer();
        }

        $this->article = $article;
        $this->dialog  = $options->get('leads_display', 'button') !== 'form';
        $this->heading = SafeContent::text($options->get('leads_heading')) ?: Text::_('PLG_CONTENT_LEADS_HEADING');
        $this->intro   = SafeContent::text($options->get('leads_intro'));
        $this->consent = SafeContent::text($options->get('leads_consent'));
        $this->inputs  = $model->getInputs();
        $this->budgets = $model->getBudgets();
        $this->captcha = $model->getCaptcha();
        $this->loadAssets();

        parent::display($tpl);
    }

    /**
     * Answers a sent form: JSON for the script, a message and the article again without it.
     */
    private function answer(): void
    {
        $app = Factory::getApplication();

        try {
            $message = $this->getModel()->submit();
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
        $app->redirect($this->action);
    }

    private function loadAssets(): void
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
