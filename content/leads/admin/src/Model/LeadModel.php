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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;

/**
 * One lead in the data manager. The data controller of TZ Portfolio calls the model named after
 * the element of the record ("lead").
 */
class LeadModel extends AddOnModel
{
    public $typeAlias      = 'com_tz_portfolio.content.leads.lead';

    protected $plugin_type = 'content';

    protected $addon_name  = 'leads';

    public function getItem($pk = null)
    {
        $pk    = (int) ($pk ?: $this->getState($this->getName() . '.id'));
        $table = $this->getTable();
        $addon = LeadsHelper::addon();
        $found = $pk > 0 && $addon && $table->load($pk) && (int) $table->extension_id === (int) $addon->id
            && $table->element === LeadsHelper::ELEMENT;
        $item  = SafeContent::data($found ? $table->value : null);

        $item->id         = $found ? (int) $table->id : 0;
        $item->created    = $found ? $table->created : '';
        $item->content_id = $found ? (int) $table->content_id : 0;

        return $item;
    }

    protected function loadFormData()
    {
        return $this->getItem();
    }

    /**
     * Only the status and the note can be changed. What the visitor wrote stays as it is.
     *
     * @param   array  $item  The row: id, extension_id, element, value
     * @param   array  $data  The posted form
     *
     * @return  array|false
     */
    public function prepareSaveData(array $item, array $data)
    {
        $lead = $this->getItem((int) $item['id']);

        if (!$lead->id) {
            $this->setError(Text::_('JERROR_NO_ITEMS_SELECTED'));

            return false;
        }

        $value           = (array) $lead;
        $value['status'] = $data['status'] ?? $lead->status;
        $value['note']   = $data['note'] ?? $lead->note;

        return [
            'id'           => $lead->id,
            'extension_id' => $item['extension_id'],
            'element'      => LeadsHelper::ELEMENT,
            'value'        => json_encode(SafeContent::data($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    // The data controller has already stored the row
    public function save($data)
    {
        Factory::getApplication()->enqueueMessage(Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));

        return true;
    }
}
