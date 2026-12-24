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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Service\Provider;

/**
 * AI Assistant add-on: suggests captions, a description and a case study in the form of an article.
 */
class Ai_assistant extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * Prints nothing in the page, so it is no element of the Layout Builder.
     */
    public function onAddContentType()
    {
        return null;
    }

    /**
     * The tab of the form, in the administrator only: every suggestion costs the owner of the site money.
     */
    public function onAddFormToArticleDescription($article = null)
    {
        $app = Factory::getApplication();

        if (!$this->addon || !$app->isClient('administrator') || !Provider::allowed()) {
            return null;
        }

        $provider = new Provider($this->params);
        $settings = $app->getIdentity()->authorise('core.edit', 'com_tz_portfolio.addon.' . (int) $this->addon->id)
            ? 'index.php?option=com_tz_portfolio&task=addon.edit&id=' . (int) $this->addon->id : '';

        if ($provider->ready()) {
            $this->loadAssets($app);
        }

        ob_start();
        require $this->getAddOnPath('admin.tmpl') . '/default.php';

        return (object) [
            'title' => Text::_('PLG_CONTENT_AI_ASSISTANT_TITLE'),
            'addon' => $this->_name,
            'group' => $this->_type,
            'html'  => ob_get_clean(),
        ];
    }

    // There is no data to save or delete with an article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onContentAfterDelete($context, $table)
    {
    }

    private function loadAssets($app): void
    {
        $wa   = $app->getDocument()->getWebAssetManager();
        $root = 'components/com_tz_portfolio/add-ons/content/ai_assistant/admin';

        $wa->registerAndUseStyle('tz_portfolio.ai_assistant', $root . '/css/ai_assistant.css', ['version' => 'auto', 'relative' => false]);
        $wa->registerAndUseScript(
            'tz_portfolio.ai_assistant',
            $root . '/js/ai_assistant.js',
            ['version' => 'auto', 'relative' => false],
            ['type' => 'module'],
            ['core', 'editor-api']
        );

        $app->getDocument()->addScriptOptions('tz_portfolio.ai_assistant', [
            'url'  => 'index.php?option=com_tz_portfolio&task=addon.exec&addon_task=suggest&addon_id=' . (int) $this->addon->id,
            'root' => Uri::root(),
        ]);

        foreach (['WORKING', 'NO_IMAGES', 'NO_TEXT', 'FAILED', 'ADDED', 'IMAGE_FAILED', 'CAPTION_OF', 'NOW', 'USE', 'CHARACTERS'] as $key) {
            Text::script('PLG_CONTENT_AI_ASSISTANT_JS_' . $key);
        }
    }
}
