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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;

HTMLHelper::_('behavior.formvalidator');

$item   = $this->item;
$chosen = GalleryHelper::chosen($item);
$noted  = array_filter($item->photos, static fn($photo) => $photo->note !== '');
$names  = implode(', ', array_map(static fn($photo) => pathinfo($photo->name, PATHINFO_FILENAME) ?: $photo->name, $chosen));
$mail   = 'mailto:' . $item->email . '?subject=' . rawurlencode($item->title) . '&body=' . rawurlencode(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_INVITE', $item->client, $this->link));
?>
<form action="<?php echo Route::_($this->action); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="row">
        <div class="col-lg-6">
            <fieldset class="options-form">
                <legend><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_GALLERY'); ?></legend>
                <?php foreach (['title', 'client', 'email', 'message', 'status', 'limit'] as $name) {
                    echo $this->form->renderField($name);
                }

                echo $this->form->getInput('id'); ?>
            </fieldset>
        </div>
        <div class="col-lg-6">
            <fieldset class="options-form">
                <legend><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_ACCESS'); ?></legend>
                <?php if ($item->id) { ?>
                <label for="proofing-link" class="form-label"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_LINK'); ?></label>
                <div class="input-group mb-2">
                    <input type="text" id="proofing-link" class="form-control" readonly value="<?php echo SafeContent::escape($this->link); ?>">
                    <button type="button" class="btn btn-secondary" data-copy="proofing-link"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_COPY'); ?></button>
                </div>
                <p><a href="<?php echo SafeContent::escape($mail); ?>"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_WRITE'); ?></a></p>
                <?php }

                foreach ($item->id ? ['expires', 'protected', 'password', 'watermark', 'watermark_text', 'new_link'] : ['expires', 'protected', 'password', 'watermark', 'watermark_text'] as $name) {
                    echo $this->form->renderField($name);
                } ?>
            </fieldset>
        </div>
    </div>
    <?php if (!$item->id) { ?>
    <div class="alert alert-info"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SAVE_FIRST'); ?></div>
    <?php } else { ?>
    <?php if ($chosen || $noted) { ?>
    <fieldset class="options-form">
        <legend><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_SELECTION'); ?></legend>
        <p><?php echo Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_COUNT_LIMIT', count($chosen), count($item->photos));
        echo $item->status !== 'open' && $item->submitted !== '' ? ' · ' . Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_SENT_ON', HTMLHelper::_('date', $item->submitted, Text::_('DATE_FORMAT_LC2'))) : ''; ?></p>
        <?php if ($item->reply !== '') { ?>
        <p class="border-start ps-3"><?php echo nl2br(SafeContent::escape($item->reply)); ?></p>
        <?php } ?>
        <?php if ($chosen) { ?>
        <label for="proofing-names" class="form-label"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_NAMES'); ?></label>
        <textarea id="proofing-names" class="form-control mb-2" rows="3" readonly><?php echo SafeContent::escape($names); ?></textarea>
        <button type="button" class="btn btn-secondary" data-copy="proofing-names"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_COPY'); ?></button>
        <?php } ?>
        <a class="btn btn-secondary" href="<?php echo SafeContent::escape(Route::_($this->tasks . 'export&' . Session::getFormToken() . '=1', false)); ?>"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_EXPORT'); ?></a>
    </fieldset>
    <?php } ?>
    <fieldset class="options-form" id="proofing-photos" data-tasks="<?php echo SafeContent::escape($this->tasks); ?>">
        <legend><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_PHOTOS'); ?> (<span data-count><?php echo count($item->photos); ?></span>)</legend>
        <label class="form-label" for="proofing-files"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_ADD'); ?></label>
        <input type="file" class="form-control" id="proofing-files" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="proofing-files-desc">
        <div id="proofing-files-desc" class="form-text"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_ADD_DESC'); ?></div>
        <div class="progress mt-3" hidden data-progress><div class="progress-bar"></div></div>
        <p class="mt-2 mb-0" role="status" data-state></p>
        <ul class="list-unstyled text-danger" data-problems></ul>
        <ul class="list-unstyled d-flex flex-wrap gap-3 mt-3 mb-0" data-list>
            <?php foreach ($item->photos as $photo) { ?>
            <li data-photo="<?php echo $photo->id; ?>" style="width: 160px">
                <img src="<?php echo SafeContent::escape($this->tasks . 'photo&photo=' . $photo->id); ?>" alt="" width="160" height="120" loading="lazy" class="rounded<?php echo $photo->chosen ? ' border border-3 border-success' : ''; ?>" style="object-fit: cover">
                <div class="small text-break"><?php echo SafeContent::escape($photo->name); ?></div>
                <?php if ($photo->chosen) { ?><span class="badge bg-success"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_CHOSEN'); ?></span><?php } ?>
                <?php if ($photo->note !== '') { ?><div class="small text-break"><span class="icon-comment" aria-hidden="true"></span> <?php echo nl2br(SafeContent::escape($photo->note)); ?></div><?php } ?>
                <button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove aria-label="<?php echo SafeContent::escape(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_REMOVE_NAME', $photo->name)); ?>"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_REMOVE'); ?></button>
            </li>
            <?php } ?>
        </ul>
    </fieldset>
    <?php } ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="jform[element]" value="gallery">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
