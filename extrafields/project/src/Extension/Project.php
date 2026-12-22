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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Project\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * Extra field "Related Project": links to other articles.
 */
class Project extends ExtraFieldCommon
{
    /**
     * The ids of the articles, joined by "|".
     */
    public static function clean($value): string
    {
        return implode('|', self::ids($value));
    }

    public static function ids($value): array
    {
        $value = is_array($value) ? $value : explode('|', is_scalar($value) ? (string) $value : '');

        return array_values(array_unique(array_filter(array_map('intval', array_filter($value, 'is_scalar')), static fn($id) => $id > 0)));
    }

    /**
     * The chosen articles the visitor may see, by title.
     *
     * @return  object[]  title, link
     */
    public function projects(): array
    {
        $ids = array_diff(self::ids($this->value), [(int) $this->article_id]);

        if (!$ids) {
            return [];
        }

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $levels = Factory::getApplication()->getIdentity()->getAuthorisedViewLevels();
        $now    = $db->quote(Factory::getDate()->toSql());
        $null   = $db->quote('0000-00-00 00:00:00');
        $query  = $db->getQuery(true)
            ->select('c.id, c.title, c.alias, c.language, cc.id AS catid, cc.alias AS category_alias')
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id AND m.main = 1')
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            ->where('c.state = 1')
            ->where('cc.published = 1')
            ->where('(c.publish_up IS NULL OR c.publish_up = ' . $null . ' OR c.publish_up <= ' . $now . ')')
            ->where('(c.publish_down IS NULL OR c.publish_down = ' . $null . ' OR c.publish_down >= ' . $now . ')')
            ->whereIn('c.id', $ids)
            ->whereIn('c.access', $levels)
            ->whereIn('cc.access', $levels)
            ->order('c.title');
        $list   = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $list[] = (object) [
                'title' => $row->title,
                'link'  => Route::_(RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid . ':' . $row->category_alias, $row->language), false),
            ];
        }

        return $list;
    }

    public function getInput($fieldValue = null, $group = null)
    {
        if (!$this->isPublished()) {
            return '';
        }

        // Sets "disabled" for a user who may not edit the value
        $this->getFieldValues();

        $app    = Factory::getApplication();
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $chosen = self::ids($fieldValue ?? $this->value);
        $query  = $db->getQuery(true)
            ->select('c.id AS value, c.title AS text')
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->where('c.id <> ' . (int) $this->article_id)
            ->where('c.state IN (0, 1)')
            ->order('c.title');

        if (!$app->isClient('administrator')) {
            $query->where('c.state = 1')->whereIn('c.access', $app->getIdentity()->getAuthorisedViewLevels());
        }

        $options = $db->setQuery($query)->loadObjectList();

        $app->getDocument()->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');

        $disabled = $this->getAttribute('disabled', '', 'input') ? ' disabled' : '';
        $select   = HTMLHelper::_('select.genericlist', $options, $this->name . '[]',
            'multiple' . ($this->isRequired() ? ' required' : '') . $disabled, 'value', 'text', $chosen, $this->getId());

        // Without a hidden input nothing is posted when the last article is removed
        return '<input type="hidden" name="' . self::escape($this->name) . '[]" value=""' . $disabled . '>'
            . '<joomla-field-fancy-select placeholder="' . self::escape(Text::_('JGLOBAL_TYPE_OR_SELECT_SOME_OPTIONS')) . '">' . $select . '</joomla-field-fancy-select>';
    }

    // There is no useful default value
    public function getInputDefault($group = null)
    {
        return '';
    }

    public function getSearchInput($defaultValue = '')
    {
        return '';
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false)
    {
    }

    // For the keyword search and Smart Search: there is no text to find
    public function getSearchTexts($value): array
    {
        return [];
    }

    public function getSearchColumn(string $column): string
    {
        return '';
    }

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function getOutput($options = [])
    {
        return $this->isPublished() ? (string) $this->loadTmplFile('output') : '';
    }

    public function getListing($options = [])
    {
        return $this->getOutput($options);
    }

    protected function prepareFieldValue($value = '')
    {
        return self::clean($value);
    }
}
