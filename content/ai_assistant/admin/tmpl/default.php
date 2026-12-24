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

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * @var TemPlaza\Component\TZ_Portfolio\AddOn\Content\Ai_assistant\Administrator\Service\Provider $provider
 * @var string $settings  Link to the options of the add-on, empty without the right to change them
 */

$esc = static fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
$t   = static fn(string $key) => Text::_('PLG_CONTENT_AI_ASSISTANT_' . $key);

if (!$provider->ready()) : ?>
    <div class="alert alert-info">
        <?php echo $t($settings ? 'SETUP' : 'SETUP_ADMIN'); ?>
        <?php if ($settings) : ?>
            <a class="alert-link" href="<?php echo Route::_($settings); ?>" target="_blank"><?php echo $t('SETUP_LINK'); ?></a>
        <?php endif; ?>
    </div>
    <?php return;
endif; ?>
<div class="tp-ai" id="tp-ai">
    <p class="tp-ai-note"><?php echo Text::sprintf('PLG_CONTENT_AI_ASSISTANT_NOTE', '<strong>' . $esc($provider->name()) . '</strong>'); ?></p>

    <div class="tp-ai-notes">
        <div class="tp-ai-head">
            <label for="tp-ai-notes"><?php echo $t('NOTES_LABEL'); ?></label>
            <button type="button" class="btn btn-sm btn-secondary" data-ai-fields><?php echo $t('FIELDS'); ?></button>
        </div>
        <textarea id="tp-ai-notes" class="form-control" rows="6" maxlength="15000" aria-describedby="tp-ai-notes-desc"
                  placeholder="<?php echo $esc($t('NOTES_HINT')); ?>"></textarea>
        <div id="tp-ai-notes-desc" class="form-text"><?php echo $t('NOTES_DESC'); ?></div>
    </div>

    <div class="tp-ai-tasks">
        <section class="tp-ai-task">
            <div>
                <h3><?php echo $t('CAPTIONS_TITLE'); ?></h3>
                <p><?php echo $t('CAPTIONS_DESC'); ?></p>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="tp-ai-empty" checked>
                    <label class="form-check-label" for="tp-ai-empty"><?php echo $t('CAPTIONS_EMPTY'); ?></label>
                </div>
            </div>
            <button type="button" class="btn btn-primary" data-ai-kind="captions"><?php echo $t('SUGGEST'); ?></button>
        </section>
        <section class="tp-ai-task">
            <div>
                <h3><?php echo $t('DESCRIPTION_TITLE'); ?></h3>
                <p><?php echo $t('DESCRIPTION_DESC'); ?></p>
            </div>
            <button type="button" class="btn btn-primary" data-ai-kind="description"><?php echo $t('SUGGEST'); ?></button>
        </section>
        <section class="tp-ai-task">
            <div>
                <h3><?php echo $t('CASE_STUDY_TITLE'); ?></h3>
                <p><?php echo $t('CASE_STUDY_DESC'); ?></p>
            </div>
            <button type="button" class="btn btn-primary" data-ai-kind="case_study"><?php echo $t('SUGGEST'); ?></button>
        </section>
    </div>

    <div class="tp-ai-status" role="status" hidden></div>

    <section class="tp-ai-result" data-ai-result="captions" hidden>
        <h3 tabindex="-1"><?php echo $t('CAPTIONS_TITLE'); ?></h3>
        <p class="form-text"><?php echo $t('CHECK'); ?></p>
        <ul class="tp-ai-images"></ul>
        <button type="button" class="btn btn-success" data-ai-use="captions"><?php echo $t('USE_CAPTIONS'); ?></button>
    </section>

    <section class="tp-ai-result" data-ai-result="description" hidden>
        <h3 tabindex="-1"><?php echo $t('DESCRIPTION_TITLE'); ?></h3>
        <p class="form-text"><?php echo $t('CHECK'); ?></p>
        <div class="tp-ai-field">
            <div class="tp-ai-head">
                <label for="tp-ai-meta"><?php echo $t('META_LABEL'); ?></label>
                <span class="form-text" data-ai-count></span>
            </div>
            <textarea id="tp-ai-meta" class="form-control" rows="3"></textarea>
            <button type="button" class="btn btn-success" data-ai-use="meta"><?php echo $t('USE_META'); ?></button>
        </div>
        <div class="tp-ai-field">
            <label for="tp-ai-intro"><?php echo $t('INTRO_LABEL'); ?></label>
            <textarea id="tp-ai-intro" class="form-control" rows="4"></textarea>
            <button type="button" class="btn btn-success" data-ai-use="intro"><?php echo $t('USE_INTRO'); ?></button>
        </div>
    </section>

    <section class="tp-ai-result" data-ai-result="case_study" hidden>
        <h3 tabindex="-1"><?php echo $t('CASE_STUDY_TITLE'); ?></h3>
        <p class="form-text"><?php echo $t('CHECK'); ?></p>
        <?php foreach (['challenge', 'solution', 'results'] as $name) : ?>
            <fieldset class="tp-ai-field" data-ai-part="<?php echo $name; ?>">
                <legend><?php echo $t(strtoupper($name)); ?></legend>
                <input type="text" class="form-control" data-ai-heading aria-label="<?php echo $esc($t('HEADING')); ?>">
                <textarea class="form-control" rows="6" data-ai-text aria-label="<?php echo $esc($t(strtoupper($name))); ?>"></textarea>
            </fieldset>
        <?php endforeach; ?>
        <button type="button" class="btn btn-success" data-ai-use="case_study"><?php echo $t('USE_CASE_STUDY'); ?></button>
        <button type="button" class="btn btn-success" data-ai-use="text"><?php echo $t('USE_TEXT'); ?></button>
    </section>
</div>
