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

/**
 * Testimonials, used by the article page and the module.
 *
 * @var  object[]  $items    The testimonials
 * @var  string    $style    grid or carousel
 * @var  integer   $columns  1 to 3
 * @var  boolean   $rating   Show the stars
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension\SafeContent;

$star = '<svg viewBox="0 0 20 20" width="18" height="18" fill="currentColor" focusable="false"><path d="m10 1.6 2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.6 7.7l5.8-.8z"/></svg>';
?>
<div class="tz-testimonials tz-testimonials--<?php echo $style; ?> tz-testimonials--cols-<?php echo $columns; ?>"<?php
    echo $style === 'carousel' ? ' role="group" aria-roledescription="carousel" aria-label="' . SafeContent::escape(Text::_('PLG_CONTENT_TESTIMONIALS_TITLE')) . '"' : ''; ?>>
    <ul class="tz-testimonials__list"<?php echo $style === 'carousel' ? ' tabindex="0"' : ''; ?>>
        <?php foreach ($items as $item) {
            $about = implode(', ', array_filter([$item->role, $item->link === '' ? $item->company : ''], 'strlen'));
        ?>
        <li class="tz-testimonials__item">
            <figure class="tz-testimonials__card">
                <?php if ($rating && $item->rating) { ?>
                <div class="tz-testimonials__rating" role="img" aria-label="<?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_TESTIMONIALS_RATING_N', $item->rating)); ?>">
                    <?php for ($i = 1; $i <= 5; $i++) { ?><span class="tz-testimonials__star<?php echo $i <= $item->rating ? ' is-on' : ''; ?>"><?php echo $star; ?></span><?php } ?>
                </div>
                <?php } ?>
                <blockquote class="tz-testimonials__quote"><p><?php echo nl2br(SafeContent::escape($item->quote)); ?></p></blockquote>
                <figcaption class="tz-testimonials__author">
                    <?php if ($item->photo !== '') {
                        $photo = SafeContent::imageData($item->photo); ?>
                    <img class="tz-testimonials__photo" src="<?php echo SafeContent::escape($photo['src']); ?>" alt="" width="48" height="48" loading="lazy">
                    <?php } elseif ($item->name !== '') { ?>
                    <span class="tz-testimonials__photo tz-testimonials__initials" aria-hidden="true"><?php echo SafeContent::escape(SafeContent::initials($item->name)); ?></span>
                    <?php } ?>
                    <span class="tz-testimonials__who">
                        <strong class="tz-testimonials__name"><?php echo SafeContent::escape($item->name); ?></strong>
                        <?php if ($about !== '' || $item->link !== '') { ?>
                        <span class="tz-testimonials__about"><?php
                            echo SafeContent::escape($about);
                            if ($item->link !== '') {
                                echo ($about !== '' ? ', ' : '') . '<a href="' . SafeContent::escape($item->link) . '" target="_blank" rel="noopener">'
                                    . SafeContent::escape($item->company !== '' ? $item->company : preg_replace('#^https?://(?:www\.)?|/$#i', '', $item->link)) . '</a>';
                            } ?></span>
                        <?php } ?>
                    </span>
                </figcaption>
                <?php if ($item->project) { ?>
                <a class="tz-testimonials__project" href="<?php echo SafeContent::escape($item->project->link); ?>"><?php
                    echo SafeContent::escape(Text::sprintf('PLG_CONTENT_TESTIMONIALS_VIEW_PROJECT', $item->project->title)); ?></a>
                <?php } ?>
            </figure>
        </li>
        <?php } ?>
    </ul>
    <?php if ($style === 'carousel') { ?>
    <div class="tz-testimonials__nav" hidden>
        <button type="button" class="tz-testimonials__button" data-tz-step="-1" aria-label="<?php echo SafeContent::escape(Text::_('JPREVIOUS')); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="m15 5-7 7 7 7"/></svg></button>
        <button type="button" class="tz-testimonials__button" data-tz-step="1" aria-label="<?php echo SafeContent::escape(Text::_('JNEXT')); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="m9 5 7 7-7 7"/></svg></button>
    </div>
    <?php } ?>
</div>
