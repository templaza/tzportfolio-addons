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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\Helper\TestimonialsHelper;

/**
 * One testimonial in the data manager. The data controller of TZ Portfolio calls the model named
 * after the element of the record ("testimonial").
 */
class TestimonialModel extends AddOnModel
{
    public $typeAlias      = 'com_tz_portfolio.content.testimonials.testimonial';

    protected $plugin_type = 'content';

    protected $addon_name  = 'testimonials';

    public function getItem($pk = null)
    {
        $pk    = (int) ($pk ?: $this->getState($this->getName() . '.id'));
        $table = $this->getTable();
        $addon = TestimonialsHelper::addon();
        $found = $pk > 0 && $addon && $table->load($pk) && (int) $table->extension_id === (int) $addon->id
            && $table->element === TestimonialsHelper::ELEMENT;
        $item  = SafeContent::data($found ? $table->value : null);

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
        AddonHelper::loadLanguage('testimonials', 'content');

        $value = SafeContent::data($data);

        foreach (['name' => 'NAME_LABEL', 'quote' => 'QUOTE_LABEL'] as $key => $label) {
            if ($value->$key === '') {
                $this->setError(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED', Text::_('PLG_CONTENT_TESTIMONIALS_' . $label)));

                return false;
            }
        }

        $item['value']      = json_encode($value);
        $item['content_id'] = 0;
        $item['ordering']   = (int) ($data['ordering'] ?? 0);
        $item['published']  = (int) ($data['published'] ?? 1) === 1 ? 1 : 0;

        return $item;
    }

    // The data controller has already stored the row
    public function save($data)
    {
        return true;
    }
}
