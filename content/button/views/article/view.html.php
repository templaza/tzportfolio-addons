<?php
/*------------------------------------------------------------------------

# Button Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;
JHtml::addIncludePath(JPATH_COMPONENT.'/helpers');

class PlgTZ_Portfolio_PlusContentButtonViewArticle extends JViewLegacy{

    protected $items             = null;
    protected $params           = null;
    protected $button          = null;
    protected $head             = false;

    public function display($tpl = null){
        $this -> items   = $this -> get('ButtonItems');
        $state          = $this -> get('State');
        $params         = $state -> get('params');
        $doc = JFactory::getDocument();
        $doc -> addStyleSheet(TZ_Portfolio_PlusUri::base(true) . '/addons/content/button/css/style.css');
        $this -> params = $params;

        if(isset($this -> items) && $this -> items && !$this->head) {
            foreach ($this->items as $_item) {
                if($model  = JModelLegacy::getInstance('Button','PlgTZ_Portfolio_PlusContentModel',
                    array('ignore_request' => true))) {
                    $model->styleInit($_item -> value);
                }
            }
            $this->head = true;
        }
        parent::display($tpl);
    }
}