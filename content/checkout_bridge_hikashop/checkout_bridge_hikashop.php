<?php
/*------------------------------------------------------------------------

# Checkout Bridge Hikashop Add-On

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2015 templaza.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

class PlgTZ_Portfolio_PlusContentCheckout_Bridge_Hikashop extends TZ_Portfolio_PlusPlugin
{
    protected $autoloadLanguage = true;

    public function onAddContentType()
    {
        $type = new stdClass();
        $lang = JFactory::getLanguage();
        $lang_key = 'PLG_' . $this->_type . '_' . $this->_name . '_TITLE';
        $lang_key = strtoupper($lang_key);

        if ($lang->hasKey($lang_key)) {
            $type->text = JText::_($lang_key);
        } else {
            $type->text = $this->_name;
        }

        $type->value = $this->_name;

        return $type;
    }

    public function onAlwaysLoadDocument($context)
    {
    }

    public function onBeforeDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default')
    {
    }

    public function onAfterDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default')
    {

    }

    public function onContentDisplayListView($context, &$article, $params, $page = 0, $layout = 'default')
    {

        if ($context == 'com_tz_portfolio_plus.users' || $context == 'com_tz_portfolio_plus.tags' || $context == 'com_tz_portfolio_plus.date') {
            $catParams = new JRegistry();
            $articleParams = new JRegistry();
            $params_1 = clone ($params);
            $tzparams = clone($this->params);

            $tzparams->merge($params_1);

            $mainCategory = TZ_Portfolio_PlusFrontHelperCategories::getCategoriesById($article->catid);
            $catParams->loadString($mainCategory->params);
            $articleParams->loadString($article->attribs);
            $a = clone($articleParams);
            $tzparams->merge($catParams);
            $tzparams->merge($a);
            $params = $tzparams;

        }
        list($extension, $vName) = explode('.', $context);
        $item = $article;
        if ($extension == 'module' || $extension == 'modules') {
            if ($path = $this->getModuleLayout($this->_type, $this->_name, $extension, $vName, $layout)) {
                // Display html
                ob_start();
                include $path;
                $html = ob_get_contents();
                ob_end_clean();
                $html = trim($html);
                return $html;
            }
        } elseif (in_array($context, array('com_tz_portfolio_plus.portfolio', 'com_tz_portfolio_plus.date'
        , 'com_tz_portfolio_plus.featured', 'com_tz_portfolio_plus.tags', 'com_tz_portfolio_plus.users'))) {

            if ($html = $this->_getViewHtml($context, $item, clone($params), $layout)) {
                return $html;
            }
        }
    }

    public function onContentDisplayArticleView($context, &$article, $params, $page = 0, $layout = null)
    {
        list($extension, $vName) = explode('.', $context);
        $item = $article;
        $catParams = new JRegistry();
        $articleParams = new JRegistry();
        $params_1 = clone ($params);
        $tzparams = clone($this->params);

        $tzparams->merge($params_1);

        $mainCategory = TZ_Portfolio_PlusFrontHelperCategories::getCategoriesById($article->catid);
        $catParams->loadString($mainCategory->params);
        $articleParams->loadString($article->attribs);
        $a = clone($articleParams);
        $tzparams->merge($catParams);
        $tzparams->merge($a);
        $params = $tzparams;
        return parent::onContentDisplayArticleView($context, $item, $params, $page, $layout);
    }
}
