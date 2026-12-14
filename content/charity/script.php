<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class plgContentCharityInstallerScript {

    function preflight( $type, $parent ) {

    }

    function postflight( $type, $parent ) {

        if ( $type == 'install' ) {

            $db = Factory::getContainer()->get(DatabaseInterface::class);

            // Build SELECT query using the query builder
            $select = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__tz_portfolio_plus_extensions'))
                ->where($db->quoteName('name') . ' = ' . $db->quote('plg_content_charity'));

            $db->setQuery($select);

            try {
                $id = (int) $db->loadResult();

                if ($id > 0) {
                    // Insert columns and values
                    $columns = ['extension_id', 'element', 'value', 'content_id', 'published', 'ordering'];
                    $values = [
                        (int) $id,
                        $db->quote('currency'),
                        $db->quote('{"title":"US.Dollar","code":"USD","sign":"$","display":"0","position":"0","default":"1","description":""}'),
                        0,
                        1,
                        0
                    ];

                    $insert = $db->getQuery(true)
                        ->insert($db->quoteName('#__tz_portfolio_plus_addon_data'))
                        ->columns($db->quoteName($columns))
                        ->values(implode(',', $values));

                    $db->setQuery($insert);
                    $db->execute();
                }
            } catch (\RuntimeException $e) {
                // Handle or log the error if needed
            }

        }

    }

}