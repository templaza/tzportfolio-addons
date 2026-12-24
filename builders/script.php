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

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

class Pkg_Tz_portfolio_buildersInstallerScript
{
    protected $minimumPhp    = '8.1.0';
    protected $minimumJoomla = '5.0.0';

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        foreach (['PHP' => [PHP_VERSION, $this->minimumPhp], 'JOOMLA' => [JVERSION, $this->minimumJoomla]] as $name => [$is, $needs]) {
            if (version_compare($is, $needs, '<')) {
                Factory::getApplication()->enqueueMessage(Text::sprintf('JLIB_INSTALLER_MINIMUM_' . $name, $needs), 'error');

                return false;
            }
        }

        if (!ComponentHelper::isInstalled('com_tz_portfolio')) {
            Factory::getApplication()->enqueueMessage(Text::_('PKG_TZ_PORTFOLIO_BUILDERS_NEEDS_TZ_PORTFOLIO'), 'warning');
        }

        return true;
    }

    /**
     * New plugins start enabled. After an update they stay as they are.
     */
    public function postflight(string $type, InstallerAdapter $adapter): void
    {
        if (!\in_array($type, ['install', 'discover_install'], true)) {
            return;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        foreach (['system' => 'tz_portfolio_builders', 'astroid' => 'tz_portfolio', 'sppagebuilder' => 'tz_portfolio'] as $folder => $element) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = :folder')
                ->where($db->quoteName('element') . ' = :element')
                ->bind(':folder', $folder)
                ->bind(':element', $element);
            $db->setQuery($query)->execute();
        }
    }
}
