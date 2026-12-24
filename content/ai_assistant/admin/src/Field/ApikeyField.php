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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * An API key. The page never holds the stored key: an empty field keeps it, and a checkbox removes it.
 */
class ApikeyField extends FormField
{
    protected $type = 'Apikey';

    protected function getInput()
    {
        $esc    = static fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        $stored = $this->stored();
        $hint   = $stored !== '' ? Text::sprintf('PLG_CONTENT_AI_ASSISTANT_KEY_SAVED', substr($stored, -4)) : (string) $this->element['hint'];
        $html   = '<input type="password" class="form-control" autocomplete="new-password" spellcheck="false" name="' . $esc($this->name) . '" id="'
            . $esc($this->id) . '" value="" placeholder="' . $esc($hint) . '">';

        if ($stored !== '') {
            $html .= '<div class="form-check mt-2"><input type="checkbox" class="form-check-input" value="1" id="' . $esc($this->id) . '_remove" name="'
                . $esc($this->getName($this->fieldname . '_remove')) . '"><label class="form-check-label" for="' . $esc($this->id) . '_remove">'
                . Text::_('PLG_CONTENT_AI_ASSISTANT_KEY_REMOVE') . '</label></div>';
        }

        return $html;
    }

    /**
     * Runs when the options are saved.
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        $value = is_scalar($value) ? preg_replace('/[^\x21-\x7E]/', '', (string) $value) : '';

        if ($value !== '') {
            return $value;
        }

        // Joomla passes no group for a field below <fields name="params">
        $removed = $input && $input->get('params.' . $this->fieldname . '_remove');

        return $removed ? '' : $this->stored();
    }

    private function stored(): string
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__tz_portfolio_extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('tz_portfolio-addon'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('content'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('ai_assistant'));

        return (string) (new Registry($db->setQuery($query)->loadResult()))->get($this->fieldname, '');
    }
}
