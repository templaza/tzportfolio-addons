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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;

/**
 * Reads people and credits.
 *
 * Both are rows in #__tz_portfolio_addon_data: a person has the element "person", the credits of
 * an article have the element "team_credits" and the id of the article in content_id.
 */
class TeamHelper
{
    public const ELEMENT = 'person';

    /**
     * The add-on, when it is installed and enabled.
     */
    public static function addon(): ?object
    {
        $addon = AddonHelper::getPlugin('content', 'team_credits');

        return is_object($addon) && !empty($addon->id) ? $addon : null;
    }

    public static function params(): Registry
    {
        return new Registry(self::addon()->params ?? null);
    }

    /**
     * People in the order of the data manager.
     *
     * @param   ?int[]   $ids        Only these people
     * @param   boolean  $published  Only published people
     *
     * @return  object[]  By id: id, name, job, photo, bio, links, listed, published, ordering
     */
    public static function people(?array $ids = null, bool $published = true): array
    {
        $addon = self::addon();

        if (!$addon || $ids === []) {
            return [];
        }

        $people = [];
        $query  = self::query((int) $addon->id, self::ELEMENT);

        if ($ids !== null) {
            $query->whereIn($query->quoteName('id'), $ids);
        }

        if ($published) {
            $query->where($query->quoteName('published') . ' = 1');
        }

        foreach (self::load($query) as $row) {
            $person = SafeContent::person($row->value);

            if ($person->name !== '') {
                $person->id              = (int) $row->id;
                $person->published       = (int) $row->published === 1;
                $person->ordering        = (int) $row->ordering;
                $people[(int) $row->id] = $person;
            }
        }

        uasort($people, static fn($a, $b) => ($a->ordering <=> $b->ordering) ?: strcoll($a->name, $b->name));

        return $people;
    }

    /**
     * The credits of an article, without the people who are not published.
     *
     * @return  object[]  role, people: list of id (0 when only a name), name, job, photo, link
     */
    public static function credits(int $article): array
    {
        $addon = self::addon();

        if (!$addon || $article < 1) {
            return [];
        }

        $query = self::query((int) $addon->id, 'team_credits')->where('content_id = :article')->bind(':article', $article, ParameterType::INTEGER);
        $rows  = self::load($query);
        $data  = $rows ? SafeContent::data($rows[0]->value)['credits'] : [];
        $known = self::people(array_merge([], ...array_column($data, 'people')));
        $links = (int) self::params()->get('team_credits_link', 1);
        $list  = [];

        foreach ($data as $row) {
            $people = [];

            foreach ($row['people'] as $id) {
                if (isset($known[$id])) {
                    $people[] = (object) [
                        'id'    => $id,
                        'name'  => $known[$id]->name,
                        'job'   => $known[$id]->job,
                        'photo' => $known[$id]->photo,
                        'link'  => $links ? self::personUrl($known[$id]) : '',
                    ];
                }
            }

            foreach (SafeContent::names($row['names']) as $name) {
                $people[] = (object) ['id' => 0, 'name' => $name, 'job' => '', 'photo' => '', 'link' => ''];
            }

            if ($people) {
                $list[] = (object) ['role' => $row['role'], 'people' => $people];
            }
        }

        return $list;
    }

    /**
     * The credits as one list of people, each with all roles.
     *
     * @return  object[]  id, name, photo, link, roles (text)
     */
    public static function byPerson(array $credits): array
    {
        $people = [];

        foreach ($credits as $credit) {
            foreach ($credit->people as $person) {
                $key            = $person->id ?: mb_strtolower($person->name);
                $people[$key] ??= (object) ((array) $person + ['roles' => []]);

                if ($credit->role !== '') {
                    $people[$key]->roles[] = $credit->role;
                }
            }
        }

        foreach ($people as $person) {
            $person->roles = implode(', ', array_unique($person->roles)) ?: $person->job;
        }

        return array_values($people);
    }

    /**
     * The projects of people that the visitor may see.
     *
     * @return  array  person id => list of project (see ProjectsHelper) with roles (text)
     */
    public static function projects(?int $person = null): array
    {
        if (!$addon = self::addon()) {
            return [];
        }

        $roles = [];

        foreach (self::load(self::query((int) $addon->id, 'team_credits')) as $row) {
            foreach (SafeContent::data($row->value)['credits'] as $credit) {
                foreach ($credit['people'] as $id) {
                    if ($person === null || $id === $person) {
                        $roles[$id][(int) $row->content_id][] = $credit['role'];
                    }
                }
            }
        }

        $projects = ProjectsHelper::get(array_merge([], ...array_map('array_keys', array_values($roles))));
        $result   = [];

        foreach ($roles as $id => $articles) {
            // In the order of the projects
            foreach (array_intersect_key($projects, $articles) as $article => $project) {
                $project           = clone $project;
                $project->roles    = implode(', ', array_unique(array_filter($articles[$article], 'strlen')));
                $result[$id][] = $project;
            }
        }

        return $result;
    }

    /**
     * The number of articles that name a person, whoever may see them.
     *
     * @return  int[]  person id => number
     */
    public static function countCredits(): array
    {
        $count = [];
        $addon = self::addon();

        foreach ($addon ? self::load(self::query((int) $addon->id, 'team_credits')) : [] as $row) {
            foreach (array_unique(array_merge([], ...array_column(SafeContent::data($row->value)['credits'], 'people'))) as $id) {
                $count[$id] = ($count[$id] ?? 0) + 1;
            }
        }

        return $count;
    }

    /**
     * The address of the page of a person.
     */
    public static function personUrl(object $person): string
    {
        $alias = ApplicationHelper::stringURLSafe($person->name);

        return self::url('person', '&id=' . (int) $person->id . ($alias !== '' ? ':' . $alias : ''));
    }

    /**
     * The address of the page with all people.
     */
    public static function teamUrl(): string
    {
        return self::url('team');
    }

    private static function url(string $view, string $vars = ''): string
    {
        $addon = (int) (self::addon()->id ?? 0);
        $item  = self::menuItem($addon);

        return Route::_('index.php?option=com_tz_portfolio&view=addon&addon_id=' . $addon . '&addon_view=' . $view . $vars . ($item ? '&Itemid=' . $item : ''), false);
    }

    /**
     * The menu item of the page of this add-on, for the language of the visitor.
     */
    private static function menuItem(int $addon): int
    {
        $app   = Factory::getApplication();
        $found = 0;

        foreach ($app->getMenu('site')->getItems('component', 'com_tz_portfolio') ?: [] as $item) {
            if (($item->query['view'] ?? '') === 'addon' && (int) ($item->query['addon_id'] ?? 0) === $addon
                && ($item->query['addon_view'] ?? '') === 'team') {
                if ($item->language === $app->getLanguage()->getTag()) {
                    return (int) $item->id;
                }

                $found = $found ?: (int) $item->id;
            }
        }

        return $found;
    }

    /**
     * Whether the site has a menu item for the page with all people.
     */
    public static function hasTeamPage(): bool
    {
        return self::menuItem((int) (self::addon()->id ?? 0)) > 0;
    }

    public static function loadStyle(): void
    {
        $wa   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $name = 'tzportfolio.content.team_credits';

        if (!$wa->assetExists('style', $name)) {
            $wa->registerStyle($name, TZ_PortfolioUri::root() . '/add-ons/content/team_credits/css/style.css', ['version' => 'auto']);
        }

        $wa->useStyle($name);
    }

    /**
     * The photo of a person, or the first letters of the name.
     */
    public static function photo(object $person, int $size): string
    {
        if ($person->photo === '') {
            return '<span class="tz-team__photo tz-team__initials" aria-hidden="true">' . SafeContent::escape(SafeContent::initials($person->name)) . '</span>';
        }

        return '<img class="tz-team__photo" src="' . SafeContent::escape(SafeContent::imageData($person->photo)['src'])
            . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy">';
    }

    private static function query(int $addon, string $element)
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        return $db->getQuery(true)
            ->select($db->quoteName(['id', 'content_id', 'value', 'published', 'ordering']))
            ->from($db->quoteName('#__tz_portfolio_addon_data'))
            ->where($db->quoteName('extension_id') . ' = :addon')
            ->where($db->quoteName('element') . ' = :element')
            ->bind(':addon', $addon, ParameterType::INTEGER)
            ->bind(':element', $element);
    }

    private static function load($query): array
    {
        return (array) Factory::getContainer()->get(DatabaseInterface::class)->setQuery($query)->loadObjectList();
    }
}
