<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/


// No direct access.
defined('_JEXEC') or die;

/** @var \TemPlaza\Component\TZ_Portfolio\AddOn\Content\Video\Site\View\Article\HtmlView $this */

$params = $this -> params;
$video  = $this -> video;

if(!$params -> get('mt_video_show', 1) || !is_object($video) || empty($video -> video_url)){
    return;
}

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$flag   = static function($value, $default) use ($video){
    return isset($video -> $value) ? (int) (bool) $video -> $value : $default;
};

// Only YouTube and Vimeo links are embedded
$url    = parse_url(trim((string) $video -> video_url));
$host   = strtolower($url['host'] ?? '');
$path   = trim($url['path'] ?? '', '/');
$query  = array(
    'autoplay'  => $flag('autoplay', 0),
    'loop'      => $flag('loop', 0),
    'muted'     => $flag('muted', 0),
    'autopause' => $flag('autopause', 1),
    'title'     => $flag('video_title', 1),
    'byline'    => $flag('byline', 1),
    'portrait'  => $flag('portrait', 1),
    'controls'  => $flag('controls', 1),
);
$src    = '';

if(in_array($host, array('youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com'), true)){
    if($host == 'youtu.be'){
        $id = $path;
    }else{
        parse_str($url['query'] ?? '', $urlQuery);
        $id = $urlQuery['v'] ?? '';
        if(!$id && preg_match('#^(?:embed|shorts|live)/([^/]+)#', $path, $match)){
            $id = $match[1];
        }
    }
    if(is_string($id) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)){
        // YouTube calls the option "mute" and only loops a single video as a playlist of itself
        $query['mute']  = $query['muted'];
        if($query['loop']){
            $query['playlist']  = $id;
        }
        $src    = 'https://www.youtube' . ($flag('no_cookie', 0) ? '-nocookie' : '') . '.com/embed/' . $id
            . '?' . http_build_query(array('iv_load_policy' => 3, 'rel' => $flag('show_rel_video', 0)) + $query);
    }
}elseif(in_array($host, array('vimeo.com', 'www.vimeo.com', 'player.vimeo.com'), true)){
    if(preg_match('#(\d+)(?:/([0-9a-f]+))?$#', $path, $match)){
        if(!empty($match[2])){
            $query['h'] = $match[2];
        }
        $src    = 'https://player.vimeo.com/video/' . $match[1] . '?' . http_build_query($query);
    }
}

if(!$src){
    return;
}

$title      = isset($video -> title) ? trim((string) $video -> title) : '';
$heading    = isset($video -> title_element) && in_array($video -> title_element, array('h1', 'h2', 'h3', 'h4', 'h5', 'h6'), true)
    ? $video -> title_element : 'h3';
$classes    = array();
foreach(preg_split('/\s+/', isset($video -> custom_class) ? trim((string) $video -> custom_class) : '') as $class){
    if(preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $class)){
        $classes[]  = $class;
    }
}
?>
<div id="<?php echo $esc($this -> videoId); ?>" class="tz-portfolio-video<?php echo $classes ? ' ' . implode(' ', $classes) : ''; ?>">
    <?php if($title !== ''){ ?>
    <<?php echo $heading; ?> class="tz-addon-title tz-video-title"><?php echo $esc($title); ?></<?php echo $heading; ?>>
    <?php } ?>
    <div class="tz_portfolio_plus_video tz-embed-responsive tz-embed-responsive-16by9">
        <iframe class="tz-embed-responsive-item" src="<?php echo $esc($src); ?>"<?php
            echo $title !== '' ? ' title="' . $esc($title) . '"' : ''; ?> allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>
    </div>
</div>
