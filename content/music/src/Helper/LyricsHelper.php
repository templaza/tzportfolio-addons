<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * The words of a song. One line of text is one line of the song:
 *
 *   # Chorus                                       the name of a part
 *   [00:19.05] Lene: [C]Lower now, [G]lower {hey!}  the time, the singer, chords and a shout of the audience
 *
 * Everything but the words may be left out. The time tags are those of an .lrc file, the chords
 * are written as in ChordPro, so words from both kinds of files can be pasted.
 */
class LyricsHelper
{
    const TIME      = '/^\s*\[(\d{1,3}):(\d{1,2}(?:[.:]\d{1,3})?)\]\s*/';
    const CHORD     = '/^[A-H](?:#|b|♯|♭)?(?:(?:maj|min|sus|dim|aug|add|m|M|\+|°|ø|\d|\(|\)|#|b)*)(?:\/[A-H](?:#|b|♯|♭)?)?$/u';
    /** The longest time one line is counted for, in seconds */
    const LONGEST   = 12;
    /** Stands for "All" until the singers of the song are known */
    const ALL       = '*';

    /**
     * The text as it is stored: no tags, no more than 40000 characters.
     *
     * @return  string
     */
    public static function clean($value){
        $value  = is_scalar($value) ? str_replace(array("\r\n", "\r"), "\n", (string) $value) : '';
        $value  = preg_replace('/[\x00-\x08\x0B-\x1F]/', '', strip_tags($value));

        return trim(mb_substr((string) $value, 0, 40000));
    }

    /**
     * The singers of the option: one per line, "Name | #color".
     *
     * @return  array  name => color
     */
    public static function singers($option){
        $singers    = array();

        foreach(preg_split('/\R/u', is_scalar($option) ? (string) $option : '') ?: array() as $line){
            $parts  = array_map('trim', explode('|', $line));

            if($parts[0] !== ''){
                $singers[$parts[0]] = preg_match('/^#[0-9a-f]{3,8}$/i', $parts[1] ?? '') ? $parts[1] : '';
            }
        }

        return $singers;
    }

    /**
     * Reads the text.
     *
     * @param   string  $text     The stored text
     * @param   array   $singers  name => color; with an empty list every name before a colon is a singer
     *
     * @return  object[]  type (line, part or gap), at (seconds or null), name, who (names), bits (chord, text, chant)
     */
    public static function parse($text, array $singers = array()){
        $rows   = array();
        $known  = array();

        foreach(array_keys($singers) as $name){
            $known[mb_strtolower($name)] = $name;
        }

        foreach(explode("\n", self::clean($text)) as $line){
            // The head of an .lrc file: [ar:...], [ti:...], [offset:...]
            if(preg_match('/^\s*\[[a-z]{2,8}:.*\]\s*$/i', $line)){
                continue;
            }

            $row    = (object) array('type' => 'line', 'at' => null, 'name' => '', 'who' => array(), 'bits' => array());

            if(preg_match(self::TIME, $line, $time)){
                $row -> at  = (int) $time[1] * 60 + (float) str_replace(':', '.', $time[2]);
                $line       = preg_replace(self::TIME, '', $line, 1);
            }

            $line   = trim($line);

            if($line === ''){
                $row -> type    = 'gap';
            }elseif($line[0] === '#'){
                $row -> type    = 'part';
                $row -> name    = trim($line, "# \t");
            }else{
                if(preg_match('/^([^:\[\]{}]{1,80}):\s+(.*)$/u', $line, $match)
                    && ($who = self::who($match[1], $known))){
                    $row -> who = $who;
                    $line       = $match[2];
                }

                $row -> bits    = self::bits($line);
            }

            // One empty line is enough, and none at the start
            if($row -> type === 'gap' && (!$rows || end($rows) -> type === 'gap')){
                continue;
            }

            $rows[] = $row;
        }

        // "All" is everybody with a line in this song, because the option may hold the singers of several groups
        $names  = array_merge(...array_values(array_map(static function($row){ return $row -> who; }, $rows)), ...array(array()));
        $names  = array_values(array_intersect($known, $names)) ?: array_values($known);

        foreach($rows as $row){
            if($row -> who === array(self::ALL)){
                $row -> who = $names;
            }
        }

        return $rows;
    }

    /**
     * The names before the colon: "Kim", "Kim + Lee" or "All".
     *
     * @return  string[]  Empty when these are words and no names
     */
    protected static function who($text, array $known){
        $names  = array();
        $all    = array('all', 'everyone', mb_strtolower(Text::_('PLG_CONTENT_MUSIC_EVERYONE')));

        foreach(preg_split('/\s*[,&+\/]\s*/u', trim($text)) as $name){
            $key    = mb_strtolower($name);

            if(in_array($key, $all, true)){
                return array($known ? self::ALL : $name);
            }
            if($known ? !isset($known[$key]) : !preg_match('/^\p{Lu}[\p{L}\p{N}.\'’-]{0,23}(?: \p{Lu}[\p{L}\p{N}.\'’-]{0,23}){0,2}$/u', $name)){
                return array();
            }

            $names[]    = $known[$key] ?? $name;
        }

        return array_values(array_unique($names));
    }

    /**
     * The words between chords and shouts.
     *
     * @return  object[]  chord, text, chant
     */
    protected static function bits($line){
        $bits   = array();
        $chord  = '';

        foreach(preg_split('/(\[[^\[\]]{1,14}\]|\{[^{}]{1,120}\})/u', $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $token){
            if($token[0] === '[' && preg_match(self::CHORD, substr($token, 1, -1))){
                if($chord !== ''){
                    $bits[] = (object) array('chord' => $chord, 'text' => '', 'chant' => false);
                }
                $chord  = substr($token, 1, -1);
                continue;
            }

            $chant  = $token[0] === '{' && substr($token, -1) === '}';
            $bits[] = (object) array('chord' => $chord, 'text' => $chant ? trim(substr($token, 1, -1)) : $token, 'chant' => $chant);
            $chord  = '';
        }

        if($chord !== ''){
            $bits[] = (object) array('chord' => $chord, 'text' => '', 'chant' => false);
        }

        return $bits;
    }

    /**
     * Whether the words have chords, shouts, singers and times.
     *
     * @return  object  chords, chants, singers, times
     */
    public static function has(array $rows){
        $has    = (object) array('chords' => false, 'chants' => false, 'singers' => false, 'times' => false);

        foreach($rows as $row){
            $has -> times   = $has -> times || $row -> at !== null;
            $has -> singers = $has -> singers || count($row -> who) > 0;

            foreach($row -> bits as $bit){
                $has -> chords  = $has -> chords || $bit -> chord !== '';
                $has -> chants  = $has -> chants || $bit -> chant;
            }
        }

        return $has;
    }

    /**
     * Who sings when: the time from a line to the next one. A line of several singers counts for each of them.
     *
     * @return  object  end (seconds), sum (seconds with a voice), lanes (name => object: seconds, blocks [from, to])
     */
    public static function lanes(array $rows){
        $timed  = array_values(array_filter($rows, static function($row){ return $row -> at !== null; }));
        $result = (object) array('end' => 0, 'sum' => 0, 'lanes' => array());

        foreach($timed as $i => $row){
            $next   = $timed[$i + 1] -> at ?? $row -> at + 4;
            $length = max(0, min(self::LONGEST, $next - $row -> at));

            $result -> end  = max($result -> end, $row -> at + $length);

            if($row -> type !== 'line' || !$row -> who || !$length){
                continue;
            }

            $result -> sum += $length;

            foreach($row -> who as $name){
                $result -> lanes[$name] = $result -> lanes[$name] ?? (object) array('seconds' => 0, 'blocks' => array());
                $lane   = $result -> lanes[$name];
                $last   = count($lane -> blocks) - 1;

                $lane -> seconds   += $length;

                if($last >= 0 && abs($lane -> blocks[$last][1] - $row -> at) < 0.05){
                    $lane -> blocks[$last][1]   = $row -> at + $length;
                }else{
                    $lane -> blocks[]   = array($row -> at, $row -> at + $length);
                }
            }
        }

        uasort($result -> lanes, static function($a, $b){ return $b -> seconds <=> $a -> seconds; });

        return $result;
    }

    /**
     * The color of the text on a color: dark on a light one, white on a dark one.
     *
     * @param   string  $color  #rgb, #rrggbb or #rrggbbaa
     *
     * @return  string
     */
    public static function ink($color){
        $hex    = ltrim((string) $color, '#');
        $hex    = strlen($hex) < 6 ? preg_replace('/(.)/', '$1$1', $hex) : $hex;
        $light  = 0;

        foreach(array(0.2126, 0.7152, 0.0722) as $i => $weight){
            $value  = hexdec(substr($hex, $i * 2, 2)) / 255;
            $light += $weight * ($value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4);
        }

        return $light > 0.18 ? '#101010' : '#fff';
    }

    /**
     * The words as HTML.
     *
     * @param   string  $text     The stored text
     * @param   array   $options  singers (name => color), chords, chants, parts (0 off, 1 on request, 2 shown), shapes
     *
     * @return  string
     */
    public static function render($text, array $options){
        $singers    = $options['singers'] ?? array();
        $rows       = self::parse($text, $singers);

        if(!array_filter($rows, static function($row){ return $row -> type === 'line'; })){
            return '';
        }

        $has    = self::has($rows);
        $esc    = static function($value){ return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
        $num    = static function($value){ return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.'); };
        $clock  = static function($value){ return floor($value / 60) . ':' . sprintf('%02d', floor($value) % 60); };
        $color  = static function($name) use ($singers, $esc){
            return !empty($singers[$name]) ? ' style="--tz-singer: ' . $esc($singers[$name]) . '; --tz-singer-ink: ' . self::ink($singers[$name]) . '"' : '';
        };
        $group  = array_unique(array_merge(array(), ...array_map(static function($row){ return $row -> who; }, $rows)));
        $all    = static function(array $who) use ($group){
            return count($group) > 2 && count($who) === count($group);
        };
        $mode   = array(
            'chords'    => $has -> chords ? (int) ($options['chords'] ?? 1) : 0,
            'chants'    => $has -> chants ? (int) ($options['chants'] ?? 2) : 0,
            'parts'     => $has -> singers && $has -> times ? (int) ($options['parts'] ?? 1) : 0,
        );
        $class  = 'tz-lyrics' . ($has -> times ? ' has-times' : '');

        foreach($mode as $name => $value){
            $class .= $value === 2 ? ' show-' . $name : '';
        }

        $html   = '<div class="' . $class . '" data-tz-lyrics data-shapes="'
            . $esc(in_array($options['shapes'] ?? '', array('guitar', 'ukulele'), true) ? $options['shapes'] : '') . '">';

        // The buttons need the script
        if(array_filter($mode)){
            $html  .= '<div class="tz-lyrics__tools" role="group" aria-label="' . $esc(Text::_('PLG_CONTENT_MUSIC_LYRICS_TOOLS')) . '" hidden>';

            foreach($mode as $name => $value){
                if($value){
                    $html  .= '<button type="button" class="tz-lyrics__tool" data-tz-lyrics-show="' . $name . '" aria-pressed="'
                        . ($value === 2 ? 'true' : 'false') . '">' . $esc(Text::_('PLG_CONTENT_MUSIC_LYRICS_' . strtoupper($name))) . '</button>';
                }
                if($value && $name === 'chords'){
                    $html  .= '<span class="tz-lyrics__key"><button type="button" class="tz-lyrics__tool" data-tz-lyrics-key="-1" aria-label="'
                        . $esc(Text::_('PLG_CONTENT_MUSIC_KEY_DOWN')) . '">&minus;</button><output aria-live="polite" title="'
                        . $esc(Text::_('PLG_CONTENT_MUSIC_KEY')) . '">0</output><button type="button" class="tz-lyrics__tool" data-tz-lyrics-key="1" aria-label="'
                        . $esc(Text::_('PLG_CONTENT_MUSIC_KEY_UP')) . '">+</button></span>';
                }
            }

            $html  .= '</div>';
        }

        if($mode['parts']){
            $lanes  = self::lanes($rows);
            $html  .= '<div class="tz-lyrics__lanes" style="--tz-end: ' . $num($lanes -> end) . '">';

            foreach($lanes -> lanes as $name => $lane){
                $html  .= '<div class="tz-lyrics__lane"' . $color($name) . '><span class="tz-lyrics__name">' . $esc($name) . '</span><span class="tz-lyrics__track">';

                foreach($lane -> blocks as $block){
                    $html  .= '<button type="button" tabindex="-1" class="tz-lyrics__block" data-at="' . $num($block[0]) . '" style="--a: ' . $num($block[0])
                        . '; --b: ' . $num($block[1] - $block[0]) . '" aria-hidden="true"></button>';
                }

                $html  .= '</span><span class="tz-lyrics__share">' . $esc(Text::sprintf('PLG_CONTENT_MUSIC_SECONDS', round($lane -> seconds))) . '</span></div>';
            }

            $html  .= '</div>';
        }

        if($mode['chords']){
            $html  .= '<div class="tz-lyrics__shapes" aria-hidden="true"></div>';
        }

        $html  .= '<div class="tz-lyrics__sheet">';
        $last   = array();

        foreach($rows as $row){
            if($row -> type === 'gap'){
                $html  .= '<div class="tz-lyrics__gap"></div>';
                continue;
            }

            $at = $row -> at !== null ? ' data-at="' . $num($row -> at) . '"' : '';

            if($row -> type === 'part'){
                $html  .= '<h4 class="tz-lyrics__part"' . $at . '>' . $esc($row -> name) . '</h4>';
                $last   = array();
                continue;
            }

            $html  .= '<p class="tz-lyrics__line"' . $at . ($row -> who && !$all($row -> who) ? $color($row -> who[0]) : '') . '>';

            if($row -> at !== null){
                $html  .= '<button type="button" class="tz-lyrics__time" hidden>' . $clock($row -> at) . '</button>';
            }
            if($row -> who){
                $names  = $all($row -> who) ? array(Text::_('PLG_CONTENT_MUSIC_EVERYONE')) : $row -> who;
                $html  .= '<span class="tz-lyrics__who' . ($row -> who === $last ? ' is-same' : '') . '">';

                foreach($names as $i => $name){
                    $html  .= ($i ? ' + ' : '') . '<b' . $color($name) . '>' . $esc($name) . '</b>';
                }

                $html  .= '</span> ';
                $last   = $row -> who;
            }

            $html  .= '<span class="tz-lyrics__words">';

            foreach($row -> bits as $bit){
                $chord  = $bit -> chord !== '' ? '<span class="tz-lyrics__chord" data-chord="' . $esc($bit -> chord) . '">' . $esc($bit -> chord) . '</span>' : '';
                $words  = $bit -> chant
                    ? '<em class="tz-lyrics__chant">' . $esc($bit -> text) . '</em>'
                    : ($bit -> text !== '' ? '<span class="tz-lyrics__text">' . $esc($bit -> text) . '</span>' : '');
                $html  .= '<span class="tz-lyrics__bit' . ($bit -> chant ? ' tz-lyrics__bit--chant' : '') . ($bit -> text === '' ? ' tz-lyrics__bit--empty' : '') . '">' . $chord . $words . '</span>';
            }

            $html  .= '</span></p>';
        }

        return $html . '</div></div>';
    }
}
