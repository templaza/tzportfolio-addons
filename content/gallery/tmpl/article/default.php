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
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;

$params = $this->params;

if (!$params->get('mt_gallery_show', 1)) {
    return;
}

$gallery = $this->gallery ?? null;
$content = is_object($gallery) ? ($gallery->gallery_content ?? null) : null;
$images  = is_object($content) && isset($content->gallery_image) ? array_values((array) $content->gallery_image) : [];

if (!count($images)) {
    return;
}

$esc = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$item       = $this->item;
$itemId     = (int) ($item->id ?? 0);
$galleryId  = !empty($this->galleryId) ? (string) $this->galleryId : 'tz-portfolio-gallery-' . $itemId;
$captions   = is_object($content) && isset($content->gallery_image_title) ? array_values((array) $content->gallery_image_title) : [];

$types          = ['grid', 'masonry', 'horizontal_masonry', 'carousel'];
$gallerytype    = (string) $params->get('mt_gallery_type', 'masonry');
$gallerytype    = in_array($gallerytype, $types, true) ? $gallerytype : 'masonry';
$titleposition  = $params->get('mt_grid_image_title_position', 'under_image') === 'on_overlay' ? 'on_overlay' : 'under_image';
$isCarousel     = $gallerytype === 'carousel';

// The image size is part of a file name: letters, numbers, dash and underscore only
$imageSize  = (string) $params->get('mt_gallery_size', 'o');
$imageSize  = preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $imageSize) ? $imageSize : 'o';

if ($isCarousel) {
    $columns        = max(1, (int) $params->get('mt_gallery_carousel_columns', 3));
    $canSlide       = count($images) > $columns;
    $height         = max(0, (int) $params->get('mt_gallery_carousel_height', 600));
    $gutters        = ['0' => '0px', '1' => '0.25rem', '2' => '0.5rem', '3' => '1rem', '4' => '1.5rem', '5' => '3rem'];
    $gutter         = (string) $params->get('mt_gallery_carousel_gutter', '0');
    $gutter         = isset($gutters[$gutter]) ? $gutter : '0';
    $autoplay       = $canSlide && $params->get('mt_gallery_carousel_autoplay', 1);
    $navigation     = $canSlide && $params->get('mt_gallery_carousel_navigation', 1);
    $dotNavigation  = $canSlide && $params->get('mt_gallery_carousel_dot_navigation', 1);
    $centerMode     = (bool) $params->get('mt_gallery_carousel_center_mode', 0);

    // The centre padding goes into a style attribute: a plain CSS length or nothing
    $centerPadding  = trim((string) $params->get('mt_gallery_carousel_center_padding', '18%'));
    $centerPadding  = preg_match('/^(?:\d{1,4}(?:\.\d{1,3})?|\.\d{1,3})(?:px|rem|em|%|vw)$/D', $centerPadding) ? $centerPadding : '18%';
}

// Title
$title      = isset($gallery->title) ? trim((string) $gallery->title) : '';
$heading    = isset($gallery->title_element) ? strtolower((string) $gallery->title_element) : 'h3';
$heading    = in_array($heading, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $heading : 'h3';

// Custom class
$classes    = ['tz-portfolio-gallery'];
foreach (preg_split('/\s+/', isset($gallery->custom_class) ? (string) $gallery->custom_class : '', -1, PREG_SPLIT_NO_EMPTY) as $class) {
    if (preg_match('/^[A-Za-z0-9_-]+$/D', $class)) {
        $classes[] = $class;
    }
}

$base           = 'images/tz_portfolio_plus/gallery/' . $itemId . '/';
$galleryClass   = 'tz_portfolio_gallery tz_portfolio_plus_gallery ' . $gallerytype . '-container';
?>
<div id="<?php echo $esc($galleryId); ?>" class="<?php echo $esc(implode(' ', $classes)); ?>">
    <?php if ($title !== '') : ?>
    <<?php echo $heading; ?> class="tz-addon-title tz-gallery-title"><?php echo $esc($title); ?></<?php echo $heading; ?>>
    <?php endif; ?>
    <div class="<?php echo $galleryClass; ?>"<?php if ($isCarousel) : ?> data-tz-gallery-carousel data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>" data-interval="3000"<?php else : ?> data-tz-gallery-lightbox data-buttons="<?php echo $esc(json_encode(array_values((array) ($this->lightboxButtons ?? ['zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'])))); ?>"<?php endif; ?>>
        <?php if ($isCarousel) : ?>
        <div class="tz-gallery-viewport">
            <div class="tz-gallery-track<?php echo $centerMode ? ' tz-gallery-center' : ''; ?>" tabindex="0" style="--tz-gallery-columns: <?php echo $columns; ?>; --tz-gallery-gutter: <?php echo $gutters[$gutter]; ?>;<?php echo $centerMode ? ' --tz-gallery-center-padding: ' . $esc($centerPadding) . ';' : ''; ?>">
        <?php endif; ?>
        <?php foreach ($images as $i => $image) :
            // Stored names are plain file names: never follow a path
            $image  = basename(str_replace('\\', '/', (string) $image));
            if ($image === '' || !in_array(strtolower(File::getExt($image)), ['bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }
            $full   = ArticleHelper::convertImageLegacy($base . $image);
            $thumb  = $full;
            if ($imageSize !== 'o') {
                $thumb  = ArticleHelper::convertImageLegacy($base . 'resize/' . File::stripExt($image)
                    . '_' . $imageSize . '.' . File::getExt($image));
            }
            $caption    = isset($captions[$i]) ? trim((string) $captions[$i]) : '';
            ?>
            <div class="gallery-listing element">
                <div class="gallery-inner">
                    <div class="gallery-image"<?php echo $isCarousel && $height ? ' style="height: ' . $height . 'px;"' : ''; ?>>
                        <?php if (!$isCarousel) : ?>
                        <a class="gallery-title" data-thumb="<?php echo $esc(Uri::root() . $thumb); ?>" data-caption="<?php echo $esc($caption); ?>" href="<?php echo $esc(Uri::root() . $full); ?>"<?php echo $caption === '' ? ' aria-label="' . $esc(Text::_('PLG_CONTENT_GALLERY_VIEW_IMAGE')) . '"' : ''; ?>>
                            <?php if ($caption !== '' && $titleposition === 'on_overlay') : ?>
                                <span class="image-caption on_overlay h5"><?php echo $esc($caption); ?></span>
                            <?php endif; ?>
                            <i class="fas fa-search" aria-hidden="true"></i>
                        </a>
                        <?php endif; ?>
                        <img src="<?php echo $esc(Uri::root() . $thumb); ?>" alt="<?php echo $esc($caption); ?>" loading="lazy" />
                    </div>
                    <?php if (!$isCarousel && $caption !== '' && $titleposition === 'under_image') : ?>
                        <h5 class="image-caption under_image"><?php echo $esc($caption); ?></h5>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if ($isCarousel) : ?>
            </div>
            <?php if ($navigation) : ?>
            <button type="button" class="tz-gallery-nav tz-gallery-prev" data-tz-gallery-prev aria-label="<?php echo $esc(Text::_('JPREVIOUS')); ?>"><span aria-hidden="true">&#8249;</span></button>
            <button type="button" class="tz-gallery-nav tz-gallery-next" data-tz-gallery-next aria-label="<?php echo $esc(Text::_('JNEXT')); ?>"><span aria-hidden="true">&#8250;</span></button>
            <?php endif; ?>
        </div>
        <?php if ($dotNavigation) : ?>
        <div class="tz-gallery-dots" data-tz-gallery-dots data-label="<?php echo $esc(Text::_('PLG_CONTENT_GALLERY_GO_TO_SLIDE')); ?>"></div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
