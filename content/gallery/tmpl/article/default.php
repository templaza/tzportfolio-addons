<?php
/*------------------------------------------------------------------------

# Gallery Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;
$params = $this->params;
if ($params->get('mt_gallery_show',1)) {
    if (isset($this->gallery) && $gallery = $this->gallery) {
        if (!isset($gallery->gallery_content) || !isset($gallery->gallery_content->gallery_image) || !count($gallery->gallery_content->gallery_image)) {
            return;
        }
        $item   =   $this->item;
        $gallerytype    =   $params->get('mt_gallery_type','masonry');
        $titleposition  =   $params->get('mt_grid_image_title_position','under_image');
        $isCarousel = $gallerytype === 'carousel';
        if ($isCarousel) {
            $columns = max(1, (int) $params->get('mt_gallery_carousel_columns', 3));
            $canSlide = count($gallery->gallery_content->gallery_image) > $columns;
            $height = (int) $params->get('mt_gallery_carousel_height', 600);
            $gutters = ['0' => '0', '1' => '0.25rem', '2' => '0.5rem', '3' => '1rem', '4' => '1.5rem', '5' => '3rem'];
            $gutter = (string) $params->get('mt_gallery_carousel_gutter', '0');
            $gutter = isset($gutters[$gutter]) ? $gutter : '0';
            $gutterSize = $gutters[$gutter];
            $autoplay = $canSlide && $params->get('mt_gallery_carousel_autoplay', 1);
            $navigation = $canSlide && $params->get('mt_gallery_carousel_navigation', 1);
            $dotNavigation = $canSlide && $params->get('mt_gallery_carousel_dot_navigation', 1);
            $centerMode = $params->get('mt_gallery_carousel_center_mode', 0);
            $centerPadding = strtr((string) $params->get('mt_gallery_carousel_center_padding', '18%'), [
                ';' => '\\3b ', '{' => '\\7b ', '}' => '\\7d ',
            ]);
        }
        //Title
        $title = (isset($gallery->title) && $gallery->title) ? $gallery->title : '';
        $heading_selector = (isset($gallery->title_element) && $gallery->title_element) ? $gallery->title_element : 'h3';

        //Custom Class
        $custom_class = (isset($gallery->custom_class) && trim($gallery->custom_class)) ? $gallery->custom_class : '';

        echo '<div id="tz-portfolio-plus-gallery" class="'.$custom_class.'">';
        if($title) {
            echo '<'.$heading_selector.' class="tz-addon-title tz-gallery-title">';
            echo $title;
            echo '</'.$heading_selector.'>';
        }
        $galleryClass = 'tz_portfolio_gallery tz_portfolio_plus_gallery '.$gallerytype.'-container';
        if ($isCarousel) {
            $galleryClass .= ' gx-'.$gutter;
        } elseif ($gallerytype === 'masonry') {
            $galleryClass .= ' uk-child-width-1-2@s uk-child-width-1-3@m';
        }
        echo '<div class="'.$galleryClass.'"';
        if ($isCarousel) {
            echo ' uk-slider="autoplay: '.($autoplay ? 'true' : 'false').'; autoplay-interval: 3000; center: '.($centerMode && $canSlide ? 'true' : 'false').'; draggable: '.($canSlide ? 'true' : 'false').'"';
        } elseif ($gallerytype === 'masonry') {
            echo ' uk-grid="masonry: pack"';
        }
        echo '>';
        if ($isCarousel) {
            echo '<div class="uk-position-relative"><div class="uk-slider-container">';
            echo '<div class="uk-slider-items uk-grid'.($centerMode && !$canSlide ? ' uk-flex-center' : '').'" style="--tz-gallery-columns: '.$columns.'; --tz-gallery-gutter: var(--bs-gutter-x, '.$gutterSize.');';
            if ($centerMode) {
                echo ' --tz-gallery-center-padding: '.htmlspecialchars($centerPadding, ENT_QUOTES, 'UTF-8').';';
            }
            echo '">';
        }
        for ($i = 0; $i<count($gallery->gallery_content->gallery_image); $i++) {
            $image      =   $gallery->gallery_content->gallery_image[$i];
            $image_size =   $params->get('mt_gallery_size','o');
            if ($image_size != 'o') {
                $thumb  =   'images/tz_portfolio_plus/gallery/'.$item->id.'/resize/'
                        . File::stripExt($image)
                        . '_' . $image_size . '.' . File::getExt($image);
            } else {
                $thumb  =   'images/tz_portfolio_plus/gallery/'.$item -> id.'/'.$image;
            }
            $thumb = ArticleHelper::convertImageLegacy($thumb);
            ?>
            <div class="gallery-listing element" data-date data-hits data-title>
                <div class="gallery-inner">
                    <div class="gallery-image"<?php echo $isCarousel ? ' style="height: '.$height.'px;"' : ''; ?>>
                        <?php if (!$isCarousel) : ?>
                        <a class="gallery-title" data-thumb="<?php echo \Joomla\CMS\Uri\Uri::root().$thumb; ?>" data-id="grid<?php echo $i; ?>" href="<?php echo ArticleHelper::convertImageLegacy('images/tz_portfolio_plus/gallery/'.$item -> id.'/'.$image); ?>">
                            <?php if (isset($gallery->caption) && $gallery->caption[$i] && $titleposition == 'on_overlay') : ?>
                                <h5 class="image-caption on_overlay"><?php echo $gallery->caption[$i]; ?></h5>
                            <?php endif; ?>
                            <i class="fas fa-search"></i>
                        </a>
                        <?php endif; ?>
                        <img src="<?php echo $thumb; ?>"<?php echo $isCarousel ? ' class="object-fit-cover w-100 h-100"' : ''; ?> />
                    </div>
                    <?php if (isset($gallery->caption) && $gallery->caption[$i] && $titleposition == 'under_image') : ?>
                        <h5 class="image-caption under_image"><?php echo $gallery->caption[$i]; ?></h5>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        }
        if ($isCarousel) {
            echo '</div></div>';
            if ($navigation) {
                echo '<a class="uk-position-center-left uk-position-small" href="#" uk-slidenav-previous uk-slider-item="previous" aria-label="'.htmlspecialchars(Text::_('JPREVIOUS'), ENT_QUOTES, 'UTF-8').'"></a>';
                echo '<a class="uk-position-center-right uk-position-small" href="#" uk-slidenav-next uk-slider-item="next" aria-label="'.htmlspecialchars(Text::_('JNEXT'), ENT_QUOTES, 'UTF-8').'"></a>';
            }
            echo '</div>';
            if ($dotNavigation) {
                echo '<ul class="uk-slider-nav uk-dotnav uk-flex-center uk-margin"></ul>';
            }
        }
        echo '</div>';
        echo '</div>';
    }
}
