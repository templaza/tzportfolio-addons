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
use Joomla\Database\ParameterType;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Donations confirmed by PayPal, kept in the add-on data of the article.
 */
class DonateModel extends BaseDatabaseModel {

    public function articleExists($articleId){
        $articleId  = (int) $articleId;
        $db         = $this -> getDatabase();
        $query      = $db -> getQuery(true)
            -> select('COUNT(*)')
            -> from($db -> quoteName('#__tz_portfolio_content'))
            -> where($db -> quoteName('id') . ' = :id')
            -> bind(':id', $articleId, ParameterType::INTEGER);

        return (bool) $db -> setQuery($query) -> loadResult();
    }

    /**
     * PayPal can send the same notification more than once.
     */
    public function donationExists($addonId, $txnId){
        $addonId    = (int) $addonId;
        $like       = '%"txn_id":"' . $txnId . '"%';
        $db         = $this -> getDatabase();
        $query      = $db -> getQuery(true)
            -> select('COUNT(*)')
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = ' . $db -> quote('donate'))
            -> where($db -> quoteName('value') . ' LIKE :txn')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':txn', $like);

        return (bool) $db -> setQuery($query) -> loadResult();
    }

    public function saveDonation($addonId, $articleId, array $donation){
        $now    = Factory::getDate() -> toSql();
        $row    = (object) array(
            'extension_id'  => (int) $addonId,
            'element'       => 'donate',
            'value'         => json_encode($donation),
            'content_id'    => (int) $articleId,
            'published'     => 1,
            'created'       => $now,
            'modified'      => $now,
        );

        try {
            return (bool) $this -> getDatabase() -> insertObject('#__tz_portfolio_addon_data', $row);
        } catch (\Exception $e) {
            return false;
        }
    }
}
