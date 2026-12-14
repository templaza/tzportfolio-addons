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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Feature\Extension\SafeContent;

if(!$this -> data){
    return;
}

$data       = $this -> data;
$esc        = array(SafeContent::class, 'escape');
$aligns     = array('left' => 'text-start', 'center' => 'text-center', 'right' => 'text-end');
$widths     = array();

foreach(SafeContent::SIZES as $size){
    $widths[$size]  = $data['feature_width_' . $size];
}

$index      = 0;
?>
<div id="<?php echo $esc($this -> blockId); ?>" class="<?php echo $esc(trim('tzportfolio-addon-feature-container ' . $data['custom_class'])); ?>">
    <?php if(!$this -> listing && ($data['title'] !== '' || $data['feature_description'] !== '')){ ?>
    <div class="<?php echo trim('tz-section-header ' . ($aligns[$data['feature_description_alignment']] ?? '')); ?>">
        <?php if($data['title'] !== ''){
            // Cleaned by SafeContent::inline()
            echo '<' . $data['title_element'] . ' class="tz-addon-section-title">' . $data['title'] . '</' . $data['title_element'] . '>';
        }
        // Cleaned by SafeContent::html()
        echo $data['feature_description']; ?>
    </div>
    <?php } ?>
    <div class="row">
        <?php foreach($data['tzportfolio_addon_features'] as $feature){
            $type       = $feature['feature_type'];
            $column     = array();
            $desc       = array();

            foreach(SafeContent::SIZES as $size){
                $column[$size]  = $feature['feature_width_' . $size] !== '' ? $feature['feature_width_' . $size] : $widths[$size];
                $desc[$size]    = $feature['desc_width_' . $size];
            }

            // "Before" and "after" say where the title goes; left and right say where the icon or image goes
            $position   = $feature['feature_position'];
            $side       = $position == 'left' || $position == 'right';
            $plain      = trim(html_entity_decode(strip_tags($feature['title']), ENT_QUOTES, 'UTF-8'));
            $link       = $feature['title_image_icon_url'] !== ''
                ? '<a href="' . $esc($feature['title_image_icon_url']) . '" target="' . $feature['target'] . '"'
                    . ($feature['target'] == '_blank' ? ' rel="noopener"' : '') . ($plain !== '' ? ' title="' . $esc($plain) . '"' : '') . '>'
                : '';
            $unlink     = $link !== '' ? '</a>' : '';

            $media      = '';

            if($type == 'icon' && $feature['feature_icon'] !== ''){
                $media  = '<div class="tz-icon">' . $link . '<span class="tz-icon-container">'
                    . '<i class="' . $esc(SafeContent::iconClasses($feature['feature_icon'])) . '" aria-hidden="true"></i>'
                    . ($link !== '' && $plain !== '' ? '<span class="visually-hidden">' . $esc($plain) . '</span>' : '')
                    . '</span>' . $unlink . '</div>';
            }elseif($type == 'image' && $feature['feature_image'] !== ''){
                $image  = HTMLHelper::_('cleanImageURL', $feature['feature_image']);
                $src    = (string) $image -> url;

                if(!preg_match('#^(?:https?:)?//#i', $src)){
                    $src    = Uri::root(true) . '/' . ltrim($src, '/');
                }

                $size   = '';

                foreach(array('width', 'height') as $attribute){
                    if(!empty($image -> attributes[$attribute]) && (int) $image -> attributes[$attribute] > 0){
                        $size  .= ' ' . $attribute . '="' . (int) $image -> attributes[$attribute] . '"';
                    }
                }

                $media  = '<span class="tz-img-container">' . $link . '<img class="tz-img-responsive" src="' . $esc($src) . '"'
                    . $size . ' loading="lazy" alt="' . $esc($plain) . '">' . $unlink . '</span>';
            }

            $title      = $feature['title'] !== ''
                ? '<' . $feature['title_element'] . ' class="tz-addon-title tz-feature-box-title">' . $link . $feature['title'] . $unlink
                    . '</' . $feature['title_element'] . '>'
                : '';
            $text       = $feature['feature_content'] !== '' ? '<div class="tz-addon-text">' . $feature['feature_content'] . '</div>' : '';
            $button     = $feature['feature_button_text'] !== ''
                ? '<a class="btn tz-btn"' . ($feature['feature_button_url'] !== '' ? ' href="' . $esc($feature['feature_button_url']) . '"' : '')
                    . '>' . $esc($feature['feature_button_text']) . '</a>'
                : '';
            ?>
        <div class="<?php echo $esc(SafeContent::columnClasses($column)); ?> tz-feature-item tz-feature-item-<?php echo $index++; ?>">
            <div class="<?php echo $esc(trim('tz-addon tz-addon-feature tz-feature--' . $type . ' ' . $feature['feature_class'])); ?>">
                <div class="<?php echo trim('tz-addon-content ' . ($aligns[$feature['feature_alignment']] ?? '')); ?>">
                <?php if($type == 'heading'){ ?>
                    <div class="row tz-media-content">
                        <div class="col"><?php
                            echo $title;
                            if($feature['meta'] !== ''){
                                echo '<' . $feature['meta_element'] . ' class="tz-feature-box-meta">' . $feature['meta'] . '</' . $feature['meta_element'] . '>';
                            } ?></div>
                        <div class="<?php echo $esc(SafeContent::columnClasses($desc) ?: 'col-12'); ?>"><?php echo $text; ?></div>
                    </div>
                <?php }elseif($type == 'divider'){ ?>
                    <div class="tz-feature-addon-divider tz-media-content"><hr></div>
                <?php }elseif($side){ ?>
                    <div class="tz-feature-media tz-feature-media--<?php echo $position; ?>">
                        <?php if($media !== ''){ ?>
                        <div class="tz-feature-media__figure"><?php echo $media; ?></div>
                        <?php } ?>
                        <div class="tz-media-body">
                            <div class="tz-media-content"><?php echo $title . $text . $button; ?></div>
                        </div>
                    </div>
                <?php }elseif($position == 'before'){ ?>
                    <?php echo $title . $media; ?>
                    <div class="tz-media-content"><?php echo $text . $button; ?></div>
                <?php }else{ ?>
                    <?php echo $media; ?>
                    <div class="tz-media-content"><?php echo $title . $text . $button; ?></div>
                <?php } ?>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>
</div>
