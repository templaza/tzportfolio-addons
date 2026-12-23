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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * One person in the data manager. The data controller of TZ Portfolio calls the model named
 * after the element of the record ("person").
 */
class PersonModel extends AddOnModel
{
    public $typeAlias      = 'com_tz_portfolio.content.team_credits.person';

    protected $plugin_type = 'content';

    protected $addon_name  = 'team_credits';

    public function getItem($pk = null)
    {
        $pk    = (int) ($pk ?: $this->getState($this->getName() . '.id'));
        $table = $this->getTable();
        $addon = TeamHelper::addon();
        $found = $pk > 0 && $addon && $table->load($pk) && (int) $table->extension_id === (int) $addon->id
            && $table->element === TeamHelper::ELEMENT;
        $item  = SafeContent::person($found ? $table->value : null);

        $item->id        = $found ? (int) $table->id : 0;
        $item->published = $found ? (int) $table->published : 1;
        $item->ordering  = $found ? (int) $table->ordering : 0;

        return $item;
    }

    protected function loadFormData()
    {
        return $this->getItem();
    }

    /**
     * Checks the form and builds the row to store.
     *
     * @param   array  $item  The row: id, extension_id, element, value
     * @param   array  $data  The posted form
     *
     * @return  array|false
     */
    public function prepareSaveData(array $item, array $data)
    {
        AddonHelper::loadLanguage('team_credits', 'content');

        $value = SafeContent::person($data);

        if ($value->name === '') {
            $this->setError(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED', Text::_('PLG_CONTENT_TEAM_CREDITS_NAME_LABEL')));

            return false;
        }

        $item['value']      = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $item['content_id'] = 0;
        $item['ordering']   = (int) ($data['ordering'] ?? 0);
        $item['published']  = (int) ($data['published'] ?? 1) === 1 ? 1 : 0;

        return $item;
    }

    // The data controller has already stored the row
    public function save($data)
    {
        Factory::getApplication()->enqueueMessage(Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));

        return true;
    }
}
