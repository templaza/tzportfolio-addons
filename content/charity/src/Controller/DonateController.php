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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

defined('_JEXEC') or die;

class DonateController extends AddOnController {
    public $paypal=   null;
    public function notification() {
        $model = $this->getModel();
        $app = Factory::getApplication();
        $this->paypal = $app->input->post->getArray();
        $addon_id       =   $this->input->getInt('addon_id');
        $params         =   new Registry();
        $params->loadString(AddonHelper::getPluginById($addon_id)->params);
        $emailbusiness    = $params->get('paypalEmail','');
        if (isset($this->paypal['business']) && $this->paypal['business']!=$emailbusiness) {
            die();
        }
        if (isset($this->paypal['payment_status'])) {
            $paypal_status = $this->paypal['payment_status'];
        } else {
            $paypal_status = '';
        }
        if (strcmp($paypal_status, 'Completed') == 0) {
            return $result = $model->savePaypal($this->paypal);
        }
        die();
    }
}