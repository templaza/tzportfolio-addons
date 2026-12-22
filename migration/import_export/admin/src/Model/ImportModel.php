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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Finder\AfterSaveEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Plugin\PluginHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\ColumnsHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\ArticleTable;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\CategoryTable;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\TagTable;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;

/**
 * Writes rows as articles, with their categories, tags, images and extra fields.
 */
class ImportModel extends BaseDatabaseModel
{
    /** Articles of the free edition, as in the list of articles */
    private const FREE_LIMIT = 50;

    private array $options   = [];

    /** @var object[] Extra fields by the name of their column */
    private array $fields    = [];

    private array $warnings  = [];

    public function getDatabase(): \Joomla\Database\DatabaseInterface
    {
        return parent::getDatabase();
    }

    /**
     * Imports rows. A row that fails does not stop the others.
     *
     * @param   array          $rows     number => row (column in lower case => text)
     * @param   array          $options  existing (skip, update, create), match (id, alias, none), category (id for
     *                                   rows without one), state (for rows without one)
     * @param   callable|null  $saved    Called with the id of the article and the number of the row
     *
     * @return  array  created, updated, skipped, failed, failed_rows, messages, stop
     */
    public function import(array $rows, array $options, ?callable $saved = null): array
    {
        $this->options = $options;
        $this->fields  = ColumnsHelper::fields($this->getDatabase());
        $log           = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'failed_rows' => [], 'messages' => [], 'stop' => false];

        PluginHelper::importPlugin('finder');

        foreach ($rows as $number => $row) {
            $this->warnings = [];
            $title          = trim((string) ($row['title'] ?? ''));

            try {
                [$action, $id] = $this->row($row);
                $log[$action]++;

                if ($saved && $id && $action !== 'skipped') {
                    $saved($id, (int) $number);
                }

                $message = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_LOG_' . strtoupper($action), $number, $title, $id);
            } catch (\OverflowException $e) {
                $log['stop']       = true;
                $log['messages'][] = ['error', $e->getMessage()];
                break;
            } catch (\Throwable $e) {
                $log['failed']++;
                $log['failed_rows'][] = (int) $number;
                $action               = 'failed';
                $message              = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_LOG_FAILED', $number, $title, $e->getMessage());
            }

            $log['messages'][] = [$action === 'failed' ? 'error' : 'info', $message];

            foreach ($this->warnings as $warning) {
                $log['messages'][] = ['warning', Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_LOG_WARNING', $number, $warning)];
            }
        }

        $this->cleanCache('com_tz_portfolio');

        return $log;
    }

    /**
     * @return  array  [created|updated|skipped, id of the article]
     */
    private function row(array $row): array
    {
        $db    = $this->getDatabase();
        $user  = Factory::getApplication()->getIdentity();
        $table = new ArticleTable($db);
        $title = trim(strip_tags((string) ($row['title'] ?? '')));

        if ($title === '') {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_TITLE_EMPTY'));
        }

        $category = isset($row['category']) && trim($row['category']) !== '' ? $this->category($row['category']) : 0;
        $id       = $this->existing($row, $title);
        $isNew    = !$id;

        if ($id) {
            if (($this->options['existing'] ?? 'skip') === 'skip') {
                return ['skipped', $id];
            }

            if (!$user->authorise('core.edit', 'com_tz_portfolio.article.' . $id)) {
                throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'));
            }

            $table->load($id);
        } else {
            $this->checkLimit();
            $category = $category ?: $this->defaultCategory();
        }

        $data = $this->data($row, $title, $isNew);

        if (!$table->bind($data) || !$table->check()) {
            throw new \RuntimeException((string) $table->getError());
        }

        if ($isNew) {
            $table->alias = $this->freeAlias($table->alias, $category);
        }

        if (!$table->store()) {
            throw new \RuntimeException((string) $table->getError());
        }

        $id = (int) $table->id;

        try {
            $this->categories($id, $category, $row);
            $this->featured($id, (int) $table->featured === 1);

            if (isset($row['tags'])) {
                $this->tags($id, ColumnsHelper::split($row['tags']));
            }

            $this->media($table, $row);
            $this->fieldValues($table, $row);
        } catch (\Throwable $e) {
            // The tables of Joomla lock and so end a transaction: a new article that is half saved is taken out by hand
            if ($isNew) {
                $this->discard($table);
            }

            throw $e;
        }

        try {
            Factory::getApplication()->getDispatcher()->dispatch('onFinderAfterSave', new AfterSaveEvent('onFinderAfterSave', [
                'context' => 'com_tz_portfolio.article', 'subject' => $table, 'isNew' => $isNew,
            ]));
        } catch (\Throwable $e) {
            $this->warnings[] = $e->getMessage();
        }

        return [$isNew ? 'created' : 'updated', $id];
    }

    /**
     * The article the row is about, or 0.
     */
    private function existing(array $row, string $title): int
    {
        $match = $this->options['match'] ?? 'alias';
        $db    = $this->getDatabase();

        if (($this->options['existing'] ?? 'skip') === 'create' || $match === 'none') {
            return 0;
        }

        if ($match === 'id') {
            $id = (int) ($row['id'] ?? 0);

            return $id > 0 ? (int) $db->setQuery('SELECT id FROM #__tz_portfolio_content WHERE id = ' . $id)->loadResult() : 0;
        }

        $alias = trim((string) ($row['alias'] ?? ''));
        $text  = $alias !== '' ? $alias : $title;
        $query = $db->getQuery(true)
            ->select('id')
            ->from($db->quoteName('#__tz_portfolio_content'))
            ->where($db->quoteName($alias !== '' ? 'alias' : 'title') . ' = :text')
            ->bind(':text', $text)
            ->order('id');

        return (int) $db->setQuery($query, 0, 1)->loadResult();
    }

    /**
     * Stops at the number of articles of the free edition.
     *
     * @throws  \OverflowException
     */
    private function checkLimit(): void
    {
        if (!defined('COM_TZ_PORTFOLIO_EDITION') || COM_TZ_PORTFOLIO_EDITION !== 'free') {
            return;
        }

        $db = $this->getDatabase();

        if ((int) $db->setQuery('SELECT COUNT(*) FROM #__tz_portfolio_content WHERE state IN (0, 1)')->loadResult() >= self::FREE_LIMIT) {
            throw new \OverflowException(Text::sprintf('COM_TZ_PORTFOLIO_ARTICLE_LIMIT_ERROR', self::FREE_LIMIT));
        }
    }

    /**
     * The columns of the article. Only what is in the file is changed.
     */
    private function data(array $row, string $title, bool $isNew): array
    {
        $user = Factory::getApplication()->getIdentity();
        $db   = $this->getDatabase();
        $data = ['title' => $title];

        if (isset($row['alias']) && trim($row['alias']) !== '') {
            $data['alias'] = trim($row['alias']);
        }

        foreach (['introtext', 'fulltext'] as $name) {
            if (isset($row[$name])) {
                $data[$name] = ComponentHelper::filterText($row[$name]);
            }
        }

        foreach (['metadesc', 'metakey'] as $name) {
            if (isset($row[$name])) {
                $data[$name] = trim(strip_tags($row[$name]));
            }
        }

        $state = mb_strtolower(trim((string) ($row['state'] ?? '')));

        if ($state !== '' || $isNew) {
            $state         = $state !== '' ? $state : mb_strtolower((string) ($this->options['state'] ?? 'unpublished'));
            $data['state'] = ColumnsHelper::STATES[$state] ?? (in_array($state, ['1', '0', '2', '-2'], true) ? (int) $state : 0);

            if (!$user->authorise('core.edit.state', 'com_tz_portfolio')) {
                unset($data['state']);
            }
        }

        if (isset($row['featured'])) {
            $data['featured'] = in_array(mb_strtolower(trim($row['featured'])), ['1', 'yes', 'true'], true) ? 1 : 0;
        }

        foreach (['created', 'publish_up', 'publish_down'] as $name) {
            if (isset($row[$name]) && ($date = $this->date($row[$name], $name)) !== null) {
                $data[$name] = $date;
            }
        }

        if (isset($row['language'])) {
            $language         = trim($row['language']);
            $data['language'] = preg_match('/^[a-z]{2,3}-[A-Z]{2}$/D', $language) ? $language : '*';
        }

        if (isset($row['access']) && trim($row['access']) !== '') {
            $access = trim($row['access']);
            $query  = $db->getQuery(true)->select('id')->from('#__viewlevels')->where('title = :title OR id = :id')
                ->bind(':title', $access)->bind(':id', $access)->order('title = ' . $db->quote($access) . ' DESC');
            $level  = (int) $db->setQuery($query, 0, 1)->loadResult();

            if ($level) {
                $data['access'] = $level;
            } else {
                $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_ACCESS', $access);
            }
        }

        if (isset($row['author']) && trim($row['author']) !== '') {
            $author = trim($row['author']);
            $query  = $db->getQuery(true)->select('id')->from('#__users')->where('username = :name OR id = :id')
                ->bind(':name', $author)->bind(':id', $author)->order('username = ' . $db->quote($author) . ' DESC');

            if ($id = (int) $db->setQuery($query, 0, 1)->loadResult()) {
                $data['created_by'] = $id;
            } else {
                $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_AUTHOR', $author);
            }
        }

        if (isset($row['field_group']) && trim($row['field_group']) !== '') {
            $group = trim($row['field_group']);
            $query = $db->getQuery(true)->select('id')->from('#__tz_portfolio_fieldgroups')->where('name = :name')->bind(':name', $group);

            if ($id = (int) $db->setQuery($query, 0, 1)->loadResult()) {
                $data['groupid'] = $id;
            } else {
                $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_GROUP', $group);
            }
        }

        if ($isNew) {
            $data += [
                'id'         => 0,
                'introtext'  => '',
                'fulltext'   => '',
                'state'      => 0,
                'access'     => (int) Factory::getApplication()->get('access', 1),
                'language'   => '*',
                'created'    => Factory::getDate()->toSql(),
                'created_by' => (int) $user->id,
                'attribs'    => '{}',
                'metadata'   => '{}',
                'media'      => '{}',
                'images'     => '{}',
                'urls'       => '{}',
                'metadesc'   => '',
                'metakey'    => '',
            ];
        } else {
            $data['modified']    = Factory::getDate()->toSql();
            $data['modified_by'] = (int) $user->id;
        }

        return $data;
    }

    /**
     * A date of the file, in the time zone of the site, as it is stored. Null when it says nothing.
     */
    private function date(string $value, string $name): ?string
    {
        $value = trim($value);

        if ($value === '' || str_starts_with($value, '0000')) {
            return $name === 'created' ? null : $this->getDatabase()->getNullDate();
        }

        try {
            return Factory::getDate($value, Factory::getApplication()->get('offset', 'UTC'))->toSql();
        } catch (\Throwable $e) {
            $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_DATE', $value);

            return null;
        }
    }

    private function freeAlias(string $alias, int $category): string
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('c.alias')
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id')
            ->where('m.catid = ' . $category);
        $used  = array_flip($db->setQuery($query)->loadColumn());
        $free  = $alias;

        for ($i = 2; isset($used[$free]); $i++) {
            $free = $alias . '-' . $i;
        }

        return $free;
    }

    private function defaultCategory(): int
    {
        $db    = $this->getDatabase();
        $id    = (int) ($this->options['category'] ?? 0);
        $query = 'SELECT id FROM #__tz_portfolio_categories WHERE parent_id > 0' . ($id ? ' AND id = ' . $id : '') . ' ORDER BY lft';
        $found = (int) $db->setQuery($query, 0, 1)->loadResult();

        if (!$found) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_CATEGORY'));
        }

        return $found;
    }

    /**
     * The category with this name, "Architecture > Hotels" for one below another. It is made when it does not exist.
     */
    private function category(string $name): int
    {
        $db     = $this->getDatabase();
        $table  = new CategoryTable($db);
        $parent = (int) $table->getRootId();
        $parts  = array_values(array_filter(array_map(static fn($part) => trim(strip_tags($part)), explode('>', $name)), 'strlen'));

        if (!$parent) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_CATEGORY'));
        }

        foreach ($parts as $level => $title) {
            $query = $db->getQuery(true)
                ->select('id')
                ->from($db->quoteName('#__tz_portfolio_categories'))
                ->where('title = :title')
                ->bind(':title', $title)
                ->where('parent_id > 0')
                ->order('level, lft');

            // One name alone also finds a category below another one
            if (count($parts) > 1) {
                $query->where('parent_id = ' . $parent);
            }

            if ($id = (int) $db->setQuery($query, 0, 1)->loadResult()) {
                $parent = $id;

                continue;
            }

            if (!Factory::getApplication()->getIdentity()->authorise('core.create', 'com_tz_portfolio')) {
                throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'));
            }

            $table = new CategoryTable($db);
            $table->setLocation($parent, 'last-child');
            $data  = [
                'id' => 0, 'parent_id' => $parent, 'extension' => 'com_tz_portfolio', 'title' => $title, 'alias' => '', 'note' => '',
                'description' => '', 'published' => 1, 'access' => 1, 'language' => '*', 'metadesc' => '', 'metakey' => '',
                'metadata' => '{}', 'params' => '{}',
            ];

            if (!$table->bind($data) || !$table->check()) {
                throw new \RuntimeException((string) $table->getError());
            }

            $table->alias = $this->freeCategoryAlias($table->alias, $parent);

            if (!$table->store()) {
                throw new \RuntimeException((string) $table->getError());
            }

            $table->rebuildPath($table->id);
            $parent = (int) $table->id;
        }

        return $parent;
    }

    private function freeCategoryAlias(string $alias, int $parent): string
    {
        $used = array_flip($this->getDatabase()->setQuery('SELECT alias FROM #__tz_portfolio_categories WHERE parent_id = ' . $parent)->loadColumn());
        $free = $alias;

        for ($i = 2; isset($used[$free]); $i++) {
            $free = $alias . '-' . $i;
        }

        return $free;
    }

    /**
     * The main category and the others.
     *
     * @param   integer  $main  0 keeps the main category
     */
    private function categories(int $id, int $main, array $row): void
    {
        $db    = $this->getDatabase();
        $table = '#__tz_portfolio_content_category_map';

        if ($main) {
            $db->setQuery('DELETE FROM ' . $table . ' WHERE contentid = ' . $id . ' AND (main = 1 OR catid = ' . $main . ')')->execute();
            $map = (object) ['contentid' => $id, 'catid' => $main, 'main' => 1];
            $db->insertObject($table, $map);
        } else {
            $main = (int) $db->setQuery('SELECT catid FROM ' . $table . ' WHERE main = 1 AND contentid = ' . $id)->loadResult();
        }

        if (!isset($row['secondary_categories'])) {
            return;
        }

        $others = array_diff(array_unique(array_map([$this, 'category'], ColumnsHelper::split($row['secondary_categories']))), [$main]);
        $db->setQuery('DELETE FROM ' . $table . ' WHERE main = 0 AND contentid = ' . $id)->execute();

        foreach ($others as $catid) {
            $map = (object) ['contentid' => $id, 'catid' => $catid, 'main' => 0];
            $db->insertObject($table, $map);
        }
    }

    private function featured(int $id, bool $featured): void
    {
        $db = $this->getDatabase();
        $db->setQuery('DELETE FROM #__tz_portfolio_content_featured_map WHERE content_id = ' . $id)->execute();

        if ($featured) {
            $map = (object) ['content_id' => $id, 'ordering' => 0];
            $db->insertObject('#__tz_portfolio_content_featured_map', $map);
        }
    }

    private function tags(int $id, array $titles): void
    {
        $db = $this->getDatabase();
        $db->setQuery('DELETE FROM #__tz_portfolio_tag_content_map WHERE contentid = ' . $id)->execute();
        $done = [];

        foreach ($titles as $title) {
            $title = trim(strip_tags($title));
            $query = $db->getQuery(true)->select('id')->from('#__tz_portfolio_tags')->where('title = :title')->bind(':title', $title);
            $tag   = $title !== '' ? (int) $db->setQuery($query, 0, 1)->loadResult() : 0;

            if (!$tag && $title !== '') {
                $table = new TagTable($db);

                if (!$table->bind(['id' => 0, 'title' => $title, 'alias' => '', 'published' => 1, 'description' => '']) || !$table->check() || !$table->store()) {
                    $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_TAG', $title, (string) $table->getError());

                    continue;
                }

                $tag = (int) $table->id;
            }

            if ($tag && !isset($done[$tag])) {
                $done[$tag] = true;
                $map        = (object) ['tagsid' => $tag, 'contentid' => $id];
                $db->insertObject('#__tz_portfolio_tag_content_map', $map);
            }
        }
    }

    /**
     * Image, gallery and video. They are written like the forms of the media types do it.
     */
    private function media(ArticleTable $table, array $row): void
    {
        $media  = json_decode((string) $table->media, true) ?: [];
        $before = json_encode([$media, $table->type]);
        $images = new ImageStore();
        $found  = '';

        if (isset($row['image']) && trim($row['image']) !== '') {
            $url = $images->article(trim($row['image']), $table->alias . '-' . (int) $table->id, (string) ($media['image']['url'] ?? ''));

            if ($url !== '') {
                $media['image']['url'] = $url;
                $found                 = 'image';
            } else {
                $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_IMAGE', trim($row['image']));
            }
        }

        if (isset($row['image_caption'])) {
            $media['image']['caption'] = trim(strip_tags($row['image_caption']));
        }

        if (isset($row['gallery']) && ($addresses = ColumnsHelper::split($row['gallery']))) {
            $gallery = $media['image_gallery'] ?? [];
            $old     = array_combine(array_values((array) ($gallery['url'] ?? [])), array_pad(array_slice(array_values((array) ($gallery['caption'] ?? [])), 0, count((array) ($gallery['url'] ?? []))), count((array) ($gallery['url'] ?? [])), ''));
            $names   = [];

            foreach ($addresses as $address) {
                $name = $images->gallery($address, (int) $table->id);

                if ($name === '') {
                    $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_IMAGE', $address);
                } elseif (!in_array($name, $names, true)) {
                    $names[] = $name;
                }
            }

            if ($names) {
                $media['image_gallery'] = [
                    'url'      => $names,
                    'caption'  => array_map(static fn($name) => $old[$name] ?? '', $names),
                    'featured' => in_array($gallery['featured'] ?? '', $names, true) ? $gallery['featured'] : $names[0],
                ];
                $found = 'image_gallery';
            }
        }

        if (isset($row['video']) && trim($row['video']) !== '') {
            if ($video = $this->video(trim($row['video']))) {
                $media['video'] = $video + ($media['video'] ?? []) + ['thumbnail' => '', 'title' => '', 'embed_code' => ''];
                $found          = 'video';
            } else {
                $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_VIDEO', trim($row['video']));
            }
        }

        $type = preg_replace('/[^a-z0-9_]/', '', mb_strtolower((string) ($row['type'] ?? '')));

        // Without a type in the file, the article shows what it has
        if ($type !== '') {
            $table->type = $type;
        } elseif ($found !== '' && (string) $table->type === '') {
            $table->type = $found;
        }

        if (json_encode([$media, $table->type]) !== $before) {
            $change = (object) ['id' => (int) $table->id, 'media' => json_encode($media), 'type' => (string) $table->type];
            $this->getDatabase()->updateObject('#__tz_portfolio_content', $change, 'id');
            $table->media = $change->media;
        }
    }

    /**
     * @return  string[]  type and code, or an empty array
     */
    private function video(string $url): array
    {
        if (preg_match('#^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m)) {
            return ['type' => 'youtube', 'code' => $m[1]];
        }

        if (preg_match('#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[^/]+/)?(\d{1,20})#', $url, $m)) {
            return ['type' => 'vimeo', 'code' => $m[1]];
        }

        return [];
    }

    private function fieldValues(ArticleTable $table, array $row): void
    {
        foreach ($this->fields as $column => $field) {
            if (!array_key_exists($column, $row)) {
                continue;
            }

            // The field checks and cleans the value, as it does in the form of the article
            $object = ExtraFieldsFrontHelper::getExtraField((int) $field->id, $table);

            if ($object && $object->isPublished()) {
                $object->onSaveArticleFieldValue(ColumnsHelper::fromCell($field, (string) $row[$column]));

                if (trim((string) $row[$column]) !== '' && !$this->hasValue((int) $table->id, (int) $field->id)) {
                    $this->warnings[] = Text::sprintf('PLG_MIGRATION_IMPORT_EXPORT_WARNING_FIELD', $field->title, mb_strimwidth($row[$column], 0, 80, '…'));
                }
            }
        }
    }

    private function hasValue(int $article, int $field): bool
    {
        return (string) $this->getDatabase()->setQuery('SELECT value FROM #__tz_portfolio_field_content_map WHERE contentid = ' . $article . ' AND fieldsid = ' . $field)->loadResult() !== '';
    }

    /**
     * Removes a new article that could not be saved completely.
     */
    private function discard(ArticleTable $table): void
    {
        $db = $this->getDatabase();
        $id = (int) $table->id;

        try {
            foreach (['content_category_map' => 'contentid', 'tag_content_map' => 'contentid', 'content_featured_map' => 'content_id', 'field_content_map' => 'contentid'] as $name => $column) {
                $db->setQuery('DELETE FROM #__tz_portfolio_' . $name . ' WHERE ' . $column . ' = ' . $id)->execute();
            }

            $table->delete($id);
        } catch (\Throwable $e) {
            // The first error is the one to report
        }
    }
}
