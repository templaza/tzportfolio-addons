<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\LyricsHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

if(!$this -> tracks){
    return;
}

$options    = $this -> options;
$tracks     = $this -> tracks;
$start      = isset($tracks[$this -> start]) ? $this -> start : 0;
$first      = $tracks[$start];
$single     = count($tracks) == 1;
$video      = false;

foreach($tracks as $track){
    $video  = $video || $track['video'];
}

$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$json       = static function($value) use ($esc){
    return $esc(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP));
};
$icon       = static function($name){
    $paths  = array(
        'play'          => 'M8 5v14l11-7z',
        'pause'         => 'M6 5h4v14H6zM14 5h4v14h-4z',
        'stop'          => 'M6 6h12v12H6z',
        'previous'      => 'M6 6h2v12H6zM9.5 12l8.5 6V6z',
        'next'          => 'M16 6h2v12h-2zM6 18l8.5-6L6 6z',
        'volume'        => 'M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4z',
        'mute'          => 'M3 9v6h4l5 5V4L7 9H3zm18.6 0L20.2 7.6 17.6 10.2 15 7.6 13.6 9l2.6 2.6-2.6 2.6L15 15.6l2.6-2.6 2.6 2.6 1.4-1.4-2.6-2.6z',
        'repeat'        => 'M7 7h10v3l4-4-4-4v3H5v6h2V7zm10 10H7v-3l-4 4 4 4v-3h12v-6h-2v4z',
        'shuffle'       => 'M10.6 9.2 5.4 4 4 5.4l5.2 5.2 1.4-1.4zM14.5 4l2 2L4 18.6 5.4 20 18 7.5l2 2V4h-5.5zm.3 9.4-1.4 1.4 3.1 3.1-2 2.1H20v-5.5l-2 2-3.2-3.1z',
        'fullscreen'    => 'M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z',
    );

    return '<svg class="tz-music__icon tz-music__icon--' . $name . '" viewBox="0 0 24 24" width="20" height="20" '
        . 'aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $paths[$name] . '"/></svg>';
};
$button     = static function($action, $label, $icons, $pressed = null, $other = '') use ($esc, $icon){
    $html   = '<button type="button" class="tz-music__button tz-music__button--' . $action . '" data-tz-music-action="'
        . $action . '" aria-label="' . $esc($label) . '"'
        . ($other !== '' ? ' data-play="' . $esc($label) . '" data-pause="' . $esc($other) . '"' : ' title="' . $esc($label) . '"')
        . ($pressed !== null ? ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"' : '') . '>';

    foreach((array) $icons as $name){
        $html  .= $icon($name);
    }

    return $html . '</button>';
};
$config     = array(
    'autoplay'  => (bool) (int) $options -> get('music_auto_play', 0),
    'volume'    => MusicHelper::volume($options -> get('music_volume', 0.8)),
    'start'     => $start,
    'book'      => (bool) $this -> book,
);
$lyrics     = array();

// The words of the songs that have some
if((int) $options -> get('music_show_lyrics', 1)){
    $modes  = MusicHelper::lyricsOptions($options);

    foreach($tracks as $i => $track){
        $words  = $track['lyrics'] !== '' ? LyricsHelper::render($track['lyrics'], $modes) : '';

        if($words !== ''){
            $lyrics[$i] = $words;
        }
    }
}
$showTitle  = (bool) (int) $options -> get('music_show_title', 1);
$showText   = (bool) (int) $options -> get('music_show_description', 1);
$tag        = $video ? 'video' : 'audio';
$cover      = !$first['video'] && $first['poster'] !== '';
?>
<div id="<?php echo $esc($this -> blockId); ?>"
     class="tz-music<?php echo $video ? ' tz-music--video' : ''; echo $single ? ' tz-music--single' : ''; echo $lyrics ? ' tz-music--words' : ''; echo $this -> book ? ' tz-music--book' : ''; ?>"
     data-tz-music="<?php echo $json($config); ?>">
    <div class="tz-music__stage"<?php echo !$first['video'] && !$cover ? ' data-empty="1"' : ''; ?>>
        <img class="tz-music__cover" src="<?php echo $cover ? $esc($first['poster']) : ''; ?>" alt=""<?php echo $cover ? '' : ' hidden'; ?>>
        <<?php echo $tag; ?> class="tz-music__media" controls preload="metadata"<?php
            echo $video ? ' playsinline' . ($first['video'] && $first['poster'] !== '' ? ' poster="' . $esc($first['poster']) . '"' : '') : '';
            echo $first['video'] ? '' : ' data-audio="1"'; ?>>
            <?php foreach($first['sources'] as $source){ ?>
            <source src="<?php echo $esc($source['src']); ?>" type="<?php echo $esc($source['type']); ?>">
            <?php } ?>
        </<?php echo $tag; ?>>
    </div>

    <div class="tz-music__bar" role="group" aria-label="<?php echo $esc(Text::_('PLG_CONTENT_MUSIC_PLAYER')); ?>" hidden>
        <div class="tz-music__buttons">
            <?php
            if(!$single){
                echo $button('previous', Text::_('PLG_CONTENT_MUSIC_PREVIOUS'), 'previous');
            }
            echo $button('play', Text::_('PLG_CONTENT_MUSIC_PLAY'), array('play', 'pause'), null, Text::_('PLG_CONTENT_MUSIC_PAUSE'));
            if((int) $options -> get('music_show_stop_btn', 1)){
                echo $button('stop', Text::_('PLG_CONTENT_MUSIC_STOP'), 'stop');
            }
            if(!$single){
                echo $button('next', Text::_('PLG_CONTENT_MUSIC_NEXT'), 'next');
            }
            ?>
        </div>
        <div class="tz-music__progress">
            <span class="tz-music__time tz-music__time--current" aria-hidden="true">0:00</span>
            <input type="range" class="tz-music__seek" min="0" max="1000" step="1" value="0"
                   aria-label="<?php echo $esc(Text::_('PLG_CONTENT_MUSIC_SEEK')); ?>">
            <span class="tz-music__time tz-music__time--duration" aria-hidden="true">0:00</span>
        </div>
        <div class="tz-music__buttons">
            <?php echo $button('mute', Text::_('PLG_CONTENT_MUSIC_MUTE'), array('volume', 'mute'), false); ?>
            <input type="range" class="tz-music__volume" min="0" max="1" step="0.05" value="<?php echo $esc($config['volume']); ?>"
                   aria-label="<?php echo $esc(Text::_('PLG_CONTENT_MUSIC_VOLUME_LABEL')); ?>">
            <?php
            if((int) $options -> get('music_show_repeat', 0)){
                echo $button('repeat', Text::_('PLG_CONTENT_MUSIC_REPEAT'), 'repeat', false);
            }
            if(!$single && (int) $options -> get('music_show_shuffle', 0)){
                echo $button('shuffle', Text::_('PLG_CONTENT_MUSIC_SHUFFLE'), 'shuffle', false);
            }
            if($video && (int) $options -> get('music_show_fullscreen', 0)){
                echo $button('fullscreen', Text::_('PLG_CONTENT_MUSIC_FULL_SCREEN'), 'fullscreen');
            }
            ?>
        </div>
    </div>

    <?php if($showTitle || $showText){ ?>
    <div class="tz-music__now" aria-live="polite">
        <?php if($showTitle){ ?>
        <div class="tz-music__title"><?php echo $esc($first['title']); ?></div>
        <?php } ?>
        <?php if($showText){
            // Cleaned by MusicHelper::description() ?>
        <div class="tz-music__description"><?php echo $first['description']; ?></div>
        <?php } ?>
    </div>
    <?php } ?>

    <ol class="tz-music__list"<?php echo $single ? ' hidden' : ''; ?>>
        <?php foreach($tracks as $i => $track){
            $data   = array('title' => $track['title'], 'poster' => $track['poster'], 'video' => $track['video'],
                'sources' => $track['sources'], 'alias' => $track['alias']); ?>
        <li class="tz-music__item<?php echo $i == $start ? ' is-current' : ''; ?>" data-tz-music-track="<?php echo $json($data); ?>">
            <a class="tz-music__track" href="<?php echo $esc($track['sources'][0]['src']); ?>"<?php echo $i == $start ? ' aria-current="true"' : ''; ?>>
                <span class="tz-music__number" aria-hidden="true"><?php echo $i + 1; ?></span>
                <span class="tz-music__name"><?php echo $esc($track['title']); ?></span>
            </a>
            <?php if($showText && $track['description'] !== ''){ ?>
            <template class="tz-music__text"><?php echo $track['description']; ?></template>
            <?php } ?>
        </li>
        <?php } ?>
    </ol>

    <?php if($lyrics){ ?>
    <div class="tz-music__words">
        <?php foreach($lyrics as $i => $words){ ?>
        <section class="tz-music__lyrics<?php echo $i == $start ? ' is-current' : ''; ?>" data-tz-music-lyrics="<?php echo $i; ?>" id="<?php echo $esc($this -> blockId . '-' . ($i + 1)); ?>">
            <<?php echo $this -> book ? 'h2' : 'h3'; ?> class="tz-music__song"><?php echo $esc($tracks[$i]['title']); ?></<?php echo $this -> book ? 'h2' : 'h3'; ?>>
            <?php
            // Built and escaped by LyricsHelper::render()
            echo $words; ?>
        </section>
        <?php } ?>
    </div>
    <?php } ?>
</div>
