<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Model;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\DonateHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

class DonateModel extends AddOnModel {
    public $_idElement = '';
    public function savePaypal($paypal) {

        $input  = Factory::getApplication()->input;

        $table      = $this->getTable();
        $key = $table->getKeyName(); // id
        $pk = (!empty($data[$key])) ? $data[$key] : (int) $this->getState($this->getName() . '.id');

        $data['element'] = $this->name;
        $data['content_id'] = $paypal['item_number'];
        $data['extension_id'] = $input->get('addon_id','');
        $data['value']  =  json_encode($paypal);
        $data['published'] = 1;
        try {

            // Load the row if saving an existing record.
            if ($pk > 0)
            {
                $table->load($pk);
                $isNew = false;
            }

            // Bind the data.
            if (!$table->bind($data))
            {
                $this->setError($table->getError());
                return false;
            }

            // Prepare the row for saving
            $this->prepareTable($table);

            // Check the data.
            if (!$table->check())
            {
                $this->setError($table->getError());
                return false;
            }

            // Store the data.
            if (!$table->store())
            {
                $this->setError($table->getError());
                return false;
            }

            // Clean the cache.
            $this->cleanCache();

        }catch (Exception $e) {

            $this->setError($e->getMessage());

            return false;

        };

        $this -> _idElement = $table->id;
        return true;
    }

    public function getIDElement() {
        return $this -> _idElement;
    }
}