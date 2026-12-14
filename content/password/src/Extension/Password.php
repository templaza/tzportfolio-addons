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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Extension;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioTemplate;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Helper\PasswordHelper;

defined('_JEXEC') or die;

/**
 * Password add-on: an article with a password hides the chosen parts and add-ons
 * until the visitor types the password, or has the permission to read without it.
 */
class Password extends AddOn
{
    protected $autoloadLanguage = true;

    /** The password posted with the article form, between the before and after save events */
    protected $pendingPassword  = null;

    /** True while the core prepares an item (between the before and after prepare events) */
    protected $preparing        = false;

    /** The locked item being prepared: array(id, addons), or null */
    protected $current          = null;

    /** The locked article of the article page: its add-ons are drawn after the prepare events */
    protected $main             = null;

    /** The context of the item being prepared */
    protected $context          = '';

    /**
     * Adds the permission to the permission fields and shows the saved password in the article form.
     */
    public function onContentPrepareForm($form, $data){
        $result = parent::onContentPrepareForm($form, $data);
        $app    = Factory::getApplication();
        $name   = $form -> getName();

        if($app -> isClient('administrator')
            && in_array($name, array('com_tz_portfolio.acl', 'com_tz_portfolio.category', 'com_tz_portfolio.article'), true)){
            $rules  = $form -> getFieldXml('rules');

            if($rules && !$rules -> xpath('action[@name="' . PasswordHelper::ACTION . '"]')){
                $action = $rules -> addChild('action');
                $action -> addAttribute('name', PasswordHelper::ACTION);
                $action -> addAttribute('title', 'TP_ADDON_CONTENT_PASSWORD_ACTION_READ_WITHOUT_PASWORD');
                $action -> addAttribute('description', 'TP_ADDON_CONTENT_PASSWORD_ACTION_READ_WITHOUT_PASWORD_DESC');

                $form -> setField($rules, null, true);
            }
        }

        if($name == 'com_tz_portfolio.article' || $name == 'com_tz_portfolio.form'){
            $id = is_array($data) ? (int) ($data['id'] ?? 0) : (is_object($data) ? (int) ($data -> id ?? 0) : 0);

            if($id > 0 && $form -> getField('ado_ct_password', 'attribs')){
                $form -> setValue('ado_ct_password', 'attribs', PasswordHelper::getPassword($id));
            }
        }

        return $result;
    }

    /**
     * Takes the password out of the options of the article: it is kept in its own row.
     */
    public function onContentBeforeSave($context, $table, $isNew, $data = array()){
        $this -> pendingPassword    = null;

        if(($context != 'com_tz_portfolio.article' && $context != 'com_tz_portfolio.form')
            || !is_object($table) || !isset($table -> attribs) || !is_string($table -> attribs)){
            return true;
        }

        $attribs    = (new Registry($table -> attribs)) -> toArray();

        // An older version kept the password in a group of its own
        unset($attribs['ado_ct_passwords']);

        // Without the field in the form the saved password is left alone
        if(array_key_exists('ado_ct_password', $attribs)){
            if(is_scalar($attribs['ado_ct_password'])){
                $this -> pendingPassword    = (string) $attribs['ado_ct_password'];
            }

            unset($attribs['ado_ct_password']);
        }

        $table -> attribs   = (new Registry($attribs)) -> toString();

        return true;
    }

    public function onContentAfterSave($context, $data, $isnew){
        if(($context == 'com_tz_portfolio.article' || $context == 'com_tz_portfolio.form')
            && $this -> pendingPassword !== null && is_object($data) && !empty($data -> id)){
            PasswordHelper::save($data -> id, $this -> pendingPassword);
        }

        $this -> pendingPassword    = null;
    }

    public function onContentAfterDelete($context, $table){
        if(($context == 'com_tz_portfolio.article' || $context == 'com_tz_portfolio.form')
            && is_object($table) && !empty($table -> id)){
            PasswordHelper::delete($table -> id);
        }
    }

    // The add-on keeps nothing of the form between validation and save
    public function onContentValidateData($form, $data){}

    public function onUserBeforeDataValidation($form, $data){}

    /**
     * Before an item is prepared: remember which add-ons are hidden for it.
     */
    public function onTPContentBeforePrepare($context, &$item, &$params, $page = 0, $layout = 'default'){
        $this -> preparing  = true;
        $this -> current    = null;
        $this -> context    = (string) $context;

        if(!is_object($item) || empty($item -> id) || !PasswordHelper::isLocked($item -> id)){
            return;
        }

        list($extension)    = explode('.', (string) $context);
        $module             = ($extension == 'module' || $extension == 'modules');
        $article            = ($context == 'com_tz_portfolio.article' && $layout != 'related');
        $options            = $this -> options($params, $module);

        $state  = array(
            'id'        => (int) $item -> id,
            'addons'    => PasswordHelper::ids($options -> get(($module || $article)
                ? 'ado_ct_protect_addons' : 'ado_ct_cat_protect_addons')),
        );

        $this -> current    = $state;

        if($article){
            $this -> main   = $state;
        }
    }

    /**
     * When the core looks up an add-on: hide the ones chosen for a locked article.
     */
    public function onTPAddOnProcess(&$addon){
        if(!is_object($addon) || !isset($addon -> id) || ($addon -> type == 'content' && $addon -> name == 'password')){
            return;
        }

        // The blocks of the article page are drawn after its prepare events
        $state  = $this -> preparing ? $this -> current : $this -> main;

        if($state && in_array((int) $addon -> id, $state['addons'], true)){
            $addon  = null;
        }
    }

    /**
     * When an extra field is prepared: hide the fields of the add-ons chosen for a locked article.
     */
    public function onTPExtraFieldPreapare(&$fieldObject, $article, $articleParams){
        if(!is_object($fieldObject) || !is_object($article) || empty($article -> id)
            || !PasswordHelper::isLocked($article -> id)){
            return;
        }

        list($extension)    = explode('.', $this -> context);
        $module             = ($extension == 'module' || $extension == 'modules');
        $options            = $this -> options($articleParams, $module);
        $ids                = PasswordHelper::ids($options -> get(($module || $this -> context == 'com_tz_portfolio.article')
            ? 'ado_ct_protect_addons' : 'ado_ct_cat_protect_addons'));

        if(!$ids){
            return;
        }

        try{
            $type   = (string) $fieldObject -> fieldname;
        }catch(\Throwable $e){
            $type   = '';
        }

        // Looked up outside the hidden list, which would answer with nothing
        $current            = $this -> current;
        $main               = $this -> main;
        $this -> current    = null;
        $this -> main       = null;
        $addon              = $type !== ''
            ? \TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper::getPlugin('extrafields', $type) : null;
        $this -> current    = $current;
        $this -> main       = $main;

        if($addon && isset($addon -> id) && in_array((int) $addon -> id, $ids, true)){
            $fieldObject    = null;
        }
    }

    /**
     * After an item is prepared: empty the protected parts of a locked article.
     */
    public function onTPContentAfterPrepare($context, &$item, &$params, $page = 0, $layout = 'default', $module = null){
        $this -> preparing  = false;
        $this -> current    = null;

        if(!is_object($item) || empty($item -> id) || !($params instanceof Registry)
            || !PasswordHelper::isLocked($item -> id)){
            return;
        }

        list($extension)    = explode('.', (string) $context);
        $inModule           = ($extension == 'module' || $extension == 'modules');
        $options            = $this -> options($params, $inModule);

        if($inModule){
            // The options of the module are named show_<item>
            foreach(PasswordHelper::names($options -> get('ado_ct_protect_items'), array('introtext')) as $name){
                $params -> set('show_' . $name, 0);

                if($name == 'introtext'){
                    $item -> introtext  = '';
                }
            }

            return;
        }

        $article    = ($context == 'com_tz_portfolio.article');
        $prefix     = $article ? '' : ($context == 'com_tz_portfolio.date' ? 'date_' : 'cat_');
        $names      = PasswordHelper::names($options -> get($article ? 'ado_ct_protect_items' : 'ado_ct_cat_protect_items'),
            array('introtext', 'fulltext'));

        foreach($names as $name){
            if($name == 'project_link'){
                $params -> set('project_link', '');
            }elseif($name == 'introtext'){
                $item -> introtext  = '';
                $params -> set('show_' . $prefix . 'intro', 0);
                $params -> set('show_search_intro', 0);
            }elseif($name == 'fulltext'){
                $item -> fulltext   = '';

                if(isset($item -> text)){
                    $item -> text   = in_array('introtext', $names, true) ? '' : (string) ($item -> introtext ?? '');
                }
            }else{
                $params -> set('show_' . $prefix . $name, 0);
                $params -> set('show_search_' . $name, 0);
            }
        }

        // Without the Password block in the layout the form takes the place of the full text,
        // so a visitor can always unlock the article
        if($article && $layout != 'related' && in_array('fulltext', $names, true) && !$this -> blockInLayout()){
            $form   = (string) $this -> _getViewHtml('com_tz_portfolio.article', $item, $params, 'default');

            $item -> fulltext   = $form;

            if(isset($item -> text)){
                $item -> text   = (in_array('introtext', $names, true) ? '' : (string) ($item -> introtext ?? '')) . $form;
            }
        }
    }

    /**
     * The message of a locked article in the listings and the modules.
     */
    public function onContentDisplayListView($context, &$article, $params, $page = 0, $layout = 'default', $module = null){
        if(!is_object($article) || empty($article -> id) || !PasswordHelper::isLocked($article -> id)){
            return null;
        }

        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'message');
    }

    /**
     * The password form of a locked article on the article page (the Password block of the layout).
     */
    public function onContentDisplayArticleView($context, &$article, $params, $page = 0, $layout = null){
        if(!is_object($article) || empty($article -> id) || !PasswordHelper::isLocked($article -> id)){
            return null;
        }

        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'default');
    }

    /**
     * Whether the layout of the article page has the Password block.
     *
     * @return  boolean
     */
    protected function blockInLayout(){
        try{
            $template   = TZ_PortfolioTemplate::getTemplate(true);
        }catch(\Throwable $e){
            return true;
        }

        if(!$template || !isset($template -> params) || !$template -> params -> get('use_single_layout_builder', 1)){
            // Without the layout builder the core draws every content add-on
            return true;
        }

        $layout = isset($template -> layout) ? json_encode($template -> layout) : '';

        return is_string($layout) && (bool) preg_match('/"password(:[a-z_]+)?"/', $layout);
    }

    /**
     * The options that apply: those of the module, or those of the add-on with the ones of the item on top.
     *
     * @param   mixed    $params  The options of the item or the module
     * @param   boolean  $module  True in a module
     *
     * @return  Registry
     */
    protected function options($params, $module){
        if($module){
            return $params instanceof Registry ? $params : new Registry();
        }

        $options    = clone $this -> params;

        if($params instanceof Registry){
            $options -> merge($params);
        }

        return $options;
    }
}
