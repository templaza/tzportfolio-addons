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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Data and markup shared by the article and the listing views of the Charity add-on.
 */
class CharityHelper
{
    protected static $cache = array();

    protected static function db(){
        return Factory::getContainer() -> get(DatabaseInterface::class);
    }

    /**
     * The default currency of the add-on (Currency Manager), or US Dollar when none is set.
     */
    public static function getCurrency($addonId){
        $addonId    = (int) $addonId;
        $key        = 'currency.' . $addonId;

        if(isset(self::$cache[$key])){
            return self::$cache[$key];
        }

        $currency   = (object) array('title' => 'US Dollar', 'code' => 'USD', 'sign' => '$', 'display' => 0, 'position' => 0);

        $db     = self::db();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('value'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = ' . $db -> quote('currency'))
            -> order($db -> quoteName('id') . ' ASC')
            -> bind(':addon', $addonId, ParameterType::INTEGER);

        $first  = null;
        foreach((array) $db -> setQuery($query) -> loadColumn() as $json){
            $value  = json_decode((string) $json);
            // The data manager keeps the state with the values; a code is three letters (ISO 4217)
            if(!is_object($value) || (isset($value -> published) && (int) $value -> published !== 1)
                || !preg_match('/^[A-Za-z]{3}$/D', (string) ($value -> code ?? ''))){
                continue;
            }
            $first  = $first ?: $value;
            if(!empty($value -> default)){
                $first  = $value;
                break;
            }
        }

        if($first){
            $currency -> title      = (string) ($first -> title ?? '');
            $currency -> code       = strtoupper((string) $first -> code);
            $currency -> sign       = (string) ($first -> sign ?? '');
            $currency -> display    = (int) ($first -> display ?? 0);
            $currency -> position   = (int) ($first -> position ?? 0);
        }

        return self::$cache[$key] = $currency;
    }

    /**
     * Number of completed donations of an article and their total.
     */
    public static function getDonated($addonId, $articleId){
        $addonId    = (int) $addonId;
        $articleId  = (int) $articleId;
        $key        = 'donated.' . $addonId . '.' . $articleId;

        if(isset(self::$cache[$key])){
            return self::$cache[$key];
        }

        $db     = self::db();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('value'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = ' . $db -> quote('donate'))
            -> where($db -> quoteName('published') . ' = 1')
            -> where($db -> quoteName('content_id') . ' = :article')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':article', $articleId, ParameterType::INTEGER);

        $result = array('countDonate' => 0, 'sumDonate' => 0.0);
        foreach((array) $db -> setQuery($query) -> loadColumn() as $json){
            $value  = json_decode((string) $json);
            if(is_object($value) && isset($value -> mc_gross) && is_numeric($value -> mc_gross)){
                $result['countDonate']++;
                $result['sumDonate']    += (float) $value -> mc_gross;
            }
        }

        return self::$cache[$key] = $result;
    }

    /**
     * An amount with the currency sign or code, as plain text (escape it when printing).
     */
    public static function money($amount, $currency){
        $amount = (float) $amount;
        $number = number_format($amount, floor($amount) == $amount ? 0 : 2, '.', ',');
        $label  = !empty($currency -> display) && $currency -> sign !== '' ? $currency -> sign : $currency -> code;

        return !empty($currency -> position) ? $number . ' ' . $label : $label . $number;
    }

    /**
     * The event dates of an article. "running" is false before the start and after the end;
     * without both dates there is no event and the block is always shown.
     */
    public static function getEvent($itemParams){
        $start  = $itemParams ? trim((string) $itemParams -> get('crt_evt_start', '')) : '';
        $end    = $itemParams ? trim((string) $itemParams -> get('crt_evt_end', '')) : '';
        $event  = array('has' => false, 'running' => true, 'end' => 0, 'remaining' => 0);

        if($start === '' || $end === '' || ($from = strtotime($start)) === false || ($to = strtotime($end)) === false){
            return $event;
        }

        $now    = Factory::getDate() -> toUnix();

        $event['has']       = true;
        $event['running']   = $now >= $from && $now <= $to;
        $event['end']       = $to;
        $event['remaining'] = max(0, $to - $now);

        return $event;
    }

    /**
     * A version of an asset file that changes when the file changes, so browsers don't keep an old copy.
     */
    protected static function fileVersion($file){
        $path   = defined('COM_TZ_PORTFOLIO_ADDON_PATH')
            ? COM_TZ_PORTFOLIO_ADDON_PATH . '/content/charity/' . $file : '';

        if($path && is_file($path)){
            return (string) filemtime($path);
        }

        return 'auto';
    }

    public static function useAssets($params, $script = false){
        $root   = TZ_PortfolioUri::root() . '/add-ons/content/charity';
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'tzportfolio.content.charity')){
            $wa -> registerStyle('tzportfolio.content.charity', $root . '/css/charity.css',
                array('version' => static::fileVersion('css/charity.css')));
            $wa -> registerStyle('tzportfolio.content.charity.style', $root . '/css/style.css',
                array('version' => static::fileVersion('css/style.css')));
            $wa -> registerScript('tzportfolio.content.charity', $root . '/js/charity.js',
                array('version' => static::fileVersion('js/charity.js')), array('defer' => true));
        }

        $wa -> useStyle('tzportfolio.content.charity');
        if($params && $params -> get('load_style', 0)){
            $wa -> useStyle('tzportfolio.content.charity.style');
        }
        if($script){
            $wa -> useScript('tzportfolio.content.charity');
        }
    }

    /**
     * Items loaded later by "Load more", infinite scroll or a filter come as HTML in a JSON answer,
     * so styles added during that request never reach the page. Print the stylesheet with the item.
     * The script is already on the page (Charity::onAlwaysLoadDocument) and sets up new items itself.
     */
    public static function renderAjaxStyles($params){
        $task   = (string) Factory::getApplication() -> getInput() -> getCmd('task', '');

        if(substr($task, -5) !== '.ajax' && $task !== 'ajax'){
            return '';
        }

        $root   = TZ_PortfolioUri::root() . '/add-ons/content/charity';
        $html   = '<link rel="stylesheet" href="' . htmlspecialchars($root . '/css/charity.css?' . static::fileVersion('css/charity.css'), ENT_QUOTES, 'UTF-8') . '">';

        if($params && $params -> get('load_style', 0)){
            $html   .= '<link rel="stylesheet" href="' . htmlspecialchars($root . '/css/style.css?' . static::fileVersion('css/style.css'), ENT_QUOTES, 'UTF-8') . '">';
        }

        return $html;
    }

    /**
     * The countdown to the end of the event. js/charity.js keeps it running.
     */
    public static function renderCountdown(array $event, $heading = 'h3'){
        $heading    = in_array($heading, array('h2', 'h3', 'h4', 'h5', 'h6'), true) ? $heading : 'h3';
        $left       = (int) $event['remaining'];
        $parts      = array(
            'days'      => array((int) floor($left / 86400), 'ADDON_DAYS'),
            'hours'     => array((int) floor(($left % 86400) / 3600), 'ADDON_HOURS'),
            'minutes'   => array((int) floor(($left % 3600) / 60), 'ADDON_MINUTES'),
            'seconds'   => array($left % 60, 'ADDON_SECONDS'),
        );

        $html   = '<div class="evens"><' . $heading . ' class="tz-charity-heading">' . htmlspecialchars(Text::_('PLG_CHARITY_REMAINING_TIME'), ENT_QUOTES, 'UTF-8')
            . '</' . $heading . '><div class="tz-charity-countdown" data-tz-charity-countdown data-end="' . (int) $event['end'] . '">';

        foreach($parts as $name => $part){
            $html   .= '<div class="dash ' . $name . '_dash"><div class="time_number" data-unit="' . $name . '">'
                . str_pad((string) $part[0], 2, '0', STR_PAD_LEFT) . '</div><span class="dash_title">'
                . htmlspecialchars(Text::_($part[1]), ENT_QUOTES, 'UTF-8') . '</span></div>';
        }

        return $html . '</div></div>';
    }

    /**
     * The progress bar with the collected amount, the number of donors and the goal.
     */
    public static function renderProgress(array $donated, $goal, $currency){
        $esc    = static function($value){
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $sum    = (float) $donated['sumDonate'];
        $goal   = max(0, (float) $goal);
        $percent    = $goal > 0 ? min(100, round($sum * 100 / $goal, 2)) : 0;

        return '<div class="donate-progress">'
            . '<div class="item-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . $percent . '">'
            . '<div class="child-prgb" style="width:' . $percent . '%;"><div class="tz-charity-bar"></div></div></div>'
            . '<div class="progress-label">'
            . '<div class="progress-ed">' . $esc(Text::_('ADDON_COLLECTED')) . ' <span>' . $esc(self::money($sum, $currency)) . '</span></div>'
            . '<div class="total">' . $esc(Text::_('ADDON_DONATOR')) . ' <span>' . (int) $donated['countDonate'] . '</span></div>'
            . '<div class="progress-final">' . $esc(Text::_('ADDON_DONATE_GOAL')) . ' <span>' . $esc(self::money($goal, $currency)) . '</span></div>'
            . '</div></div>';
    }
}
