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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * Chooses people of the data manager.
 */
class PersonField extends ListField
{
    protected $type = 'Person';

    protected function getOptions()
    {
        $options = parent::getOptions();

        foreach (TeamHelper::people(null, false) as $person) {
            $text      = $person->name . ($person->job !== '' ? ' (' . $person->job . ')' : '')
                . ($person->published ? '' : ' [' . Text::_('JUNPUBLISHED') . ']');
            $options[] = HTMLHelper::_('select.option', (string) $person->id, $text);
        }

        return $options;
    }
}
