<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

class PlgTZ_Portfolio_PlusContentCommentViewArticle extends JViewLegacy{
    protected $item     = null;
    protected $params   = null;
    protected $audio    = null;
    protected $state    = null;
    protected $addon    = null;

    public function display($tpl = null){
        $item           = $this -> get('Item');
        $this -> item   = $item;
        $state          = $this -> get('State');
        $params         = $state -> get('params');
        $this -> state  = $state;
        $this -> addon  = $state -> get($this -> getName().'.addon');
        $this -> params = $params;

        parent::display($tpl);
    }
}