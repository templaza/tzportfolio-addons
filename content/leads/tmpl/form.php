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
 * The request form, see FormHelper::render()
 *
 * @var  object  $form  id, action, title, hidden, dialog, heading, intro, consent, inputs, budgets, captcha
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Captcha\Captcha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;

$id    = 'tz-leads-' . $form->id;
$types = ['email' => 'email', 'phone' => 'tel'];
$auto  = ['name' => 'name', 'email' => 'email', 'phone' => 'tel', 'company' => 'organization'];
?>
<div class="tz-leads">
    <?php if ($form->dialog) { ?>
    <button type="button" class="tz-leads__button tz-leads__open" aria-haspopup="dialog" hidden><?php echo SafeContent::escape($form->heading); ?></button>
    <?php } ?>
    <div class="tz-leads__panel" id="<?php echo $id; ?>" data-tz-dialog="<?php echo (int) $form->dialog; ?>">
        <form class="tz-leads__form" action="<?php echo SafeContent::escape($form->action); ?>" method="post" aria-labelledby="<?php echo $id; ?>-title">
            <div class="tz-leads__title" id="<?php echo $id; ?>-title" role="heading" aria-level="2"><?php echo SafeContent::escape($form->heading); ?></div>
            <div class="tz-leads__intro">
                <?php echo nl2br(SafeContent::escape($form->intro)); ?>
                <span class="tz-leads__project"><?php echo Text::sprintf('PLG_CONTENT_LEADS_ABOUT', '<strong>' . SafeContent::escape($form->title) . '</strong>'); ?></span>
            </div>
            <?php foreach ($form->inputs as $name => $state) {
                $field = $id . '-' . $name;
                $attr  = ' id="' . $field . '" name="tz_leads[' . $name . ']"' . ($state === 2 ? ' required' : ''); ?>
            <div class="tz-leads__field<?php echo $name === 'message' ? ' tz-leads__field--wide' : ''; ?>">
                <label for="<?php echo $field; ?>"><?php echo Text::_('PLG_CONTENT_LEADS_' . strtoupper($name) . '_LABEL'); ?><?php
                    if ($state !== 2) { ?> <span class="tz-leads__optional"><?php echo Text::_('PLG_CONTENT_LEADS_OPTIONAL_HINT'); ?></span><?php } ?></label>
                <?php if ($name === 'message') { ?>
                <textarea rows="5" maxlength="<?php echo SafeContent::TEXTS[$name]; ?>"<?php echo $attr; ?>></textarea>
                <?php } elseif ($name === 'budget') { ?>
                <select<?php echo $attr; ?>>
                    <option value=""><?php echo Text::_('PLG_CONTENT_LEADS_BUDGET_SELECT'); ?></option>
                    <?php foreach ($form->budgets as $budget) { ?>
                    <option><?php echo SafeContent::escape($budget); ?></option>
                    <?php } ?>
                </select>
                <?php } else { ?>
                <input type="<?php echo $types[$name] ?? 'text'; ?>" maxlength="<?php echo SafeContent::TEXTS[$name]; ?>" autocomplete="<?php echo $auto[$name]; ?>"<?php echo $attr; ?>>
                <?php } ?>
            </div>
            <?php } ?>
            <div class="tz-leads__trap" aria-hidden="true">
                <label for="<?php echo $id; ?>-website">Website</label>
                <input type="text" id="<?php echo $id; ?>-website" name="tz_leads_website" tabindex="-1" autocomplete="off">
            </div>
            <?php if ($form->consent !== '') { ?>
            <label class="tz-leads__consent">
                <input type="checkbox" name="tz_leads[consent]" value="1" required>
                <span><?php echo nl2br(SafeContent::escape($form->consent)); ?></span>
            </label>
            <?php } ?>
            <?php if ($form->captcha !== '') { ?>
            <div class="tz-leads__field tz-leads__field--wide">
                <?php echo Captcha::getInstance($form->captcha, ['namespace' => 'tz_leads'])->display('tz_leads_captcha', $id . '-captcha', 'required'); ?>
            </div>
            <?php } ?>
            <div class="tz-leads__actions">
                <button type="submit" class="tz-leads__button"><?php echo Text::_('PLG_CONTENT_LEADS_SEND'); ?></button>
                <button type="button" class="tz-leads__close" hidden><?php echo Text::_('JCANCEL'); ?></button>
            </div>
            <div class="tz-leads__status" role="status"></div>
            <input type="hidden" name="tz_leads_form" value="<?php echo SafeContent::escape($form->id); ?>">
            <?php foreach ($form->hidden as $name => $value) { ?>
            <input type="hidden" name="<?php echo SafeContent::escape($name); ?>" value="<?php echo SafeContent::escape($value); ?>">
            <?php } ?>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </div>
</div>
