<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_content
 *
 * @copyright   (C) 2008 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\Component\Categories\Administrator\Helper\CategoriesHelper;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Item Model for an Article.
 *
 * @since  1.6
 */

class CurrencyModel extends AddOnModel
{
    /**
     * The type alias for this content type (for example, 'com_content.article').
     *
     * @var    string
     * @since  3.2
     */
    public $typeAlias = 'com_tz_portfolio.content.charity.currency';
    protected $plugin_type  = 'content';
    protected $addon_name = 'charity';

    public function save($data)
    {
        // Get data with home
        $idNew      = $data['id'];
        $newDefault = $data['default'];
        if(isset($newDefault) && $newDefault == 1) {
            $db     = $this -> getDatabase();
            $query  = $db -> getQuery(true)
                -> select('*')
                -> from('#__tz_portfolio_plus_addon_data')
                -> where('value LIKE '.$db -> quote('%"default":"1"%'))
                -> where('id != '.$idNew);
            $db -> setQuery($query);

            $homeData = $db -> loadObjectList();
            if($homeData){
                // un default
                foreach($homeData as $hi => $hdata) {
                    $homeValue          = json_decode($hdata -> value);
                    $homeValue->default = "0";
                    $homeId             = $hdata -> id;
                    $registry           = new Registry();
                    $registry->loadObject($homeValue);
                    $homeValue  = (string) $registry;
                    self::unDefault($homeValue,$homeId);
                }
            }
        }
        return true;
    }

    public function unDefault($homeValue,$homeId) {

        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true);
        $query -> update('#__tz_portfolio_plus_addon_data')
            -> set('value='.$db -> quote($homeValue))
            -> where('id='.$homeId);
        $db -> setQuery($query);
        $db -> execute();

        return true;

    }
}
