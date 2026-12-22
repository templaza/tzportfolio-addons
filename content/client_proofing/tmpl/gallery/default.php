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

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;

$gallery = $this->gallery;
$open    = $gallery->status === 'open';
$count   = count(GalleryHelper::chosen($gallery));
$photo   = GalleryHelper::url($gallery, 'photo') . '&photo=';
$facts   = array_filter([
    $gallery->client !== '' ? Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_FOR', $gallery->client) : '',
    Text::plural('PLG_CONTENT_CLIENT_PROOFING_N_PHOTOS', count($gallery->photos)),
    $open && $gallery->limit ? Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_CHOOSE_LIMIT', $gallery->limit) : '',
    $gallery->expires !== '' ? Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_UNTIL', HTMLHelper::_('date', $gallery->expires, Text::_('DATE_FORMAT_LC3'), false)) : '',
]);
$texts   = [];

foreach (['SAVING', 'SAVED', 'ERROR_SAVE', 'ERROR_LIMIT', 'ERROR_NONE', 'COUNT', 'COUNT_LIMIT', 'POSITION'] as $key) {
    $texts[$key] = Text::_('PLG_CONTENT_CLIENT_PROOFING_' . $key);
}
?>
<!DOCTYPE html>
<html lang="<?php echo SafeContent::escape(Factory::getApplication()->getLanguage()->getTag()); ?>" dir="<?php echo Factory::getApplication()->getLanguage()->isRtl() ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo SafeContent::escape($this->title . ' - ' . $this->site); ?></title>
    <link rel="stylesheet" href="<?php echo SafeContent::escape($this->file('css/style.css')); ?>">
</head>
<body class="tz-proof tz-proof--<?php echo $this->theme; ?>" style="--tz-proof-accent: <?php echo $this->accent; ?>">
    <header class="tz-proof__head">
        <p class="tz-proof__brand">
            <?php if ($this->logo !== '') { ?>
            <img src="<?php echo SafeContent::escape($this->logo); ?>" alt="<?php echo SafeContent::escape($this->site); ?>">
            <?php } else { echo SafeContent::escape($this->site); } ?>
        </p>
        <h1><?php echo SafeContent::escape($this->title); ?></h1>
        <p class="tz-proof__facts"><?php echo SafeContent::escape(implode(' · ', $facts)); ?></p>
        <?php if ($gallery->message !== '') { ?>
        <p class="tz-proof__intro"><?php echo nl2br(SafeContent::escape($gallery->message)); ?></p>
        <?php } ?>
        <?php if ($this->error !== '') { ?>
        <p class="tz-proof__message tz-proof__message--error" role="alert"><?php echo SafeContent::escape($this->error); ?></p>
        <?php } ?>
        <?php if (!$open) { ?>
        <p class="tz-proof__message" role="status"><?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_SENT', $count, $gallery->submitted !== '' ? HTMLHelper::_('date', $gallery->submitted, Text::_('DATE_FORMAT_LC2')) : '')); ?></p>
        <?php } ?>
    </header>
    <main>
        <form action="<?php echo SafeContent::escape(GalleryHelper::url($gallery, 'save')); ?>" method="post" id="tz-proof-form"
              data-ping="<?php echo SafeContent::escape(GalleryHelper::url($gallery, 'ping')); ?>" data-limit="<?php echo $gallery->limit; ?>"
              data-open="<?php echo (int) $open; ?>" data-texts="<?php echo SafeContent::escape(json_encode($texts)); ?>">
            <?php if (!$gallery->photos) { ?>
            <p class="tz-proof__message"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_EMPTY'); ?></p>
            <?php } else { ?>
            <div class="tz-proof__filter" role="group" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_FILTER')); ?>" hidden>
                <button type="button" aria-pressed="true" data-filter="all"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_ALL'); ?></button>
                <button type="button" aria-pressed="false" data-filter="chosen"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_CHOSEN'); ?></button>
            </div>
            <ul class="tz-proof__photos">
                <?php foreach ($gallery->photos as $i => $item) {
                    $name = SafeContent::escape($item->name); ?>
                <li class="tz-proof__photo<?php echo $item->chosen ? ' is-chosen' : ''; ?>" data-photo="<?php echo $item->id; ?>" style="--r: <?php echo round($item->width / $item->height, 4); ?>">
                    <a href="<?php echo SafeContent::escape($photo . $item->id . '&size=l'); ?>" target="_blank" class="tz-proof__open" aria-label="<?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_VIEW', $item->name)); ?>">
                        <img src="<?php echo SafeContent::escape($photo . $item->id . '&size=s'); ?>" alt="" width="<?php echo $item->width; ?>" height="<?php echo $item->height; ?>"<?php echo $i > 7 ? ' loading="lazy"' : ''; ?> decoding="async" draggable="false">
                    </a>
                    <label class="tz-proof__heart">
                        <input type="checkbox" name="chosen[]" value="<?php echo $item->id; ?>" aria-label="<?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_CHOOSE', $item->name)); ?>"<?php echo $item->chosen ? ' checked' : '', $open ? '' : ' disabled'; ?>>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5 4.2 12.8a5 5 0 0 1 7-7.1l.8.8.8-.8a5 5 0 0 1 7 7.1z"/></svg>
                    </label>
                    <div class="tz-proof__name"><span><?php echo $name; ?></span></div>
                    <textarea name="notes[<?php echo $item->id; ?>]" rows="2" maxlength="1000" class="tz-proof__note" aria-label="<?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_NOTE_FOR', $item->name)); ?>"
                              placeholder="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_NOTE')); ?>"<?php echo $open ? '' : ' readonly'; ?>><?php echo SafeContent::escape($item->note); ?></textarea>
                </li>
                <?php } ?>
            </ul>
            <p class="tz-proof__message tz-proof__none" hidden><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_NONE_CHOSEN'); ?></p>
            <?php } ?>
            <?php if ($open && $gallery->photos) { ?>
            <div class="tz-proof__bar">
                <strong class="tz-proof__count" aria-live="polite"><?php echo $gallery->limit ? Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_COUNT_LIMIT', $count, $gallery->limit) : Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_COUNT', $count); ?></strong>
                <span class="tz-proof__state" role="status"></span>
                <noscript><button type="submit" class="tz-proof__button tz-proof__button--plain"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SAVE'); ?></button></noscript>
                <button type="submit" name="submit" value="1" class="tz-proof__button" id="tz-proof-send"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SUBMIT'); ?></button>
            </div>
            <?php } ?>
            <input type="hidden" name="all" value="1">
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </main>

    <dialog class="tz-proof__viewer" id="tz-proof-viewer" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_VIEWER')); ?>">
        <div class="tz-proof__stage">
            <img alt="" draggable="false">
            <button type="button" class="tz-proof__nav tz-proof__nav--prev" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_PREVIOUS')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
            <button type="button" class="tz-proof__nav tz-proof__nav--next" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_NEXT')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
            <button type="button" class="tz-proof__close" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_CLOSE')); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
        </div>
        <div class="tz-proof__panel">
            <p class="tz-proof__title"><span class="tz-proof__file"></span> <span class="tz-proof__position"></span></p>
            <textarea rows="2" maxlength="1000" aria-label="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_NOTE_LABEL')); ?>" placeholder="<?php echo SafeContent::escape(Text::_('PLG_CONTENT_CLIENT_PROOFING_NOTE')); ?>"<?php echo $open ? '' : ' readonly'; ?>></textarea>
            <button type="button" class="tz-proof__button tz-proof__button--plain tz-proof__toggle" aria-pressed="false"<?php echo $open ? '' : ' disabled'; ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5 4.2 12.8a5 5 0 0 1 7-7.1l.8.8.8-.8a5 5 0 0 1 7 7.1z"/></svg><span><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_CHOOSE_THIS'); ?></span></button>
            <p class="tz-proof__state" role="status"></p>
        </div>
    </dialog>

    <?php if ($open) { ?>
    <dialog class="tz-proof__confirm" id="tz-proof-confirm" aria-labelledby="tz-proof-confirm-title">
        <h2 id="tz-proof-confirm-title"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SUBMIT_TITLE'); ?></h2>
        <p><strong class="tz-proof__count"></strong></p>
        <p><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SUBMIT_TEXT'); ?></p>
        <label for="tz-proof-reply"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_REPLY_LABEL'); ?></label>
        <textarea id="tz-proof-reply" name="reply" form="tz-proof-form" rows="3" maxlength="5000"></textarea>
        <p class="tz-proof__message tz-proof__message--error" role="alert" hidden></p>
        <div class="tz-proof__actions">
            <button type="button" class="tz-proof__button tz-proof__button--plain" data-close><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_BACK'); ?></button>
            <button type="button" class="tz-proof__button" data-send><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SUBMIT'); ?></button>
        </div>
    </dialog>
    <?php } ?>
    <script src="<?php echo SafeContent::escape($this->file('js/client_proofing.js')); ?>"></script>
</body>
</html>
