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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnDataController;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper\JcontentHelper;

/**
 * Runs the migration, one small batch of articles for each request.
 */
class MigrateController extends AddOnDataController
{
    protected $default_view = 'migrate';

    /**
     * Migrates the next articles and answers with JSON.
     */
    public function run()
    {
        $user   = $this -> app -> getIdentity();

        if(!Session::checkToken('post')){
            $this -> answer(null, Text::_('JINVALID_TOKEN'), 403);
        }

        if(!$user -> authorise('core.manage', 'com_tz_portfolio') || !$user -> authorise('core.create', 'com_tz_portfolio')){
            $this -> answer(null, Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'), 403);
        }

        $model  = $this -> getModel('Migrate', '', array('base_path' => $this -> basePath));

        if(!$model || empty($this -> addon -> id)){
            $this -> answer(null, Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 500);
        }

        $model -> setState('migrate.addon_id', (int) $this -> addon -> id);

        try{
            $result = $model -> migrate(JcontentHelper::filters($this -> input -> post -> get('jform', array(), 'array')));
        }catch(\Throwable $e){
            $this -> answer(null, $e -> getMessage(), 500);
        }

        $this -> answer($result);
    }

    /**
     * Sends a JSON answer and ends the request: the page of the data manager is not rendered.
     */
    protected function answer($data, $message = null, $status = 200)
    {
        // Nothing that was printed before may break the JSON
        while(ob_get_level()){
            ob_end_clean();
        }

        $this -> app -> setHeader('Status', (string) (int) $status, true);
        $this -> app -> setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this -> app -> setHeader('Cache-Control', 'no-store', true);
        $this -> app -> sendHeaders();

        echo new JsonResponse($data, $message, $status >= 400);

        $this -> app -> close();
    }
}
