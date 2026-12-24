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

namespace TemPlaza\Plugin\System\TZ_Portfolio_Builders\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use YOOtheme\Application;

/**
 * What the plugins for Astroid and SP Page Builder share, and the dynamic content for YOOtheme Pro.
 */
final class Builders extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onAfterInitialise' => 'onAfterInitialise'];
    }

    /**
     * YOOtheme Pro has started when its own system plugin has run. It is not there on most sites.
     */
    public function onAfterInitialise(): void
    {
        if (class_exists(Application::class, false) && ComponentHelper::isEnabled('com_tz_portfolio')) {
            Application::getInstance()->load(\dirname(__DIR__, 2) . '/yootheme/bootstrap.php');
        }
    }
}
