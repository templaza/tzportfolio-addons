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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;

HTMLHelper::_('behavior.formvalidator');

$item = $this->item;
$rows = [];

foreach (['name', 'email', 'phone', 'company', 'budget', 'message'] as $key) {
    if ($item->$key !== '') {
        $text = SafeContent::escape($item->$key);

        if ($key === 'email') {
            $text = '<a href="mailto:' . $text . '?subject=' . SafeContent::escape(rawurlencode($item->article)) . '">' . $text . '</a>';
        } elseif ($key === 'phone') {
            $text = '<a href="tel:' . preg_replace('/[^0-9+]/', '', $item->$key) . '">' . $text . '</a>';
        }

        $rows[Text::_('PLG_CONTENT_LEADS_' . strtoupper($key) . '_LABEL')] = nl2br($text);
    }
}

foreach ($item->fields as $label => $text) {
    $rows[SafeContent::escape($label)] = nl2br(SafeContent::escape($text));
}
?>
<form action="<?php echo Route::_($this->action); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="main-card p-3">
        <?php if (!$item->id) { ?>
        <div class="alert alert-warning mb-0"><?php echo Text::_('JERROR_NO_ITEMS_SELECTED'); ?></div>
        <?php } else { ?>
        <div class="row">
            <div class="col-lg-7">
                <h2 class="h3"><?php echo SafeContent::escape($item->article ?: $item->name); ?></h2>
                <p class="text-muted"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC2')); ?></p>
                <table class="table">
                    <tbody>
                        <?php foreach ($rows as $label => $text) { ?>
                        <tr>
                            <th scope="row" class="w-25"><?php echo $label; ?></th>
                            <td class="text-break"><?php echo $text; ?></td>
                        </tr>
                        <?php } ?>
                        <tr>
                            <th scope="row"><?php echo Text::_('PLG_CONTENT_LEADS_SOURCE_LABEL'); ?></th>
                            <td><?php echo Text::_(['form_builder' => 'PLG_CONTENT_LEADS_SOURCE_FORM_BUILDER', 'shortlist' => 'PLG_CONTENT_LEADS_SOURCE_SHORTLIST'][$item->source] ?? 'PLG_CONTENT_LEADS_SOURCE_LEADS'); ?></td>
                        </tr>
                        <?php if ($item->consent) { ?>
                        <tr>
                            <th scope="row"><?php echo Text::_('PLG_CONTENT_LEADS_CONSENT_GIVEN'); ?></th>
                            <td><?php echo Text::_('JYES'); ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="col-lg-5">
                <?php echo $this->form->renderField('status'), $this->form->renderField('note'), $this->form->getInput('id'); ?>
            </div>
        </div>
        <?php } ?>
        <input type="hidden" name="task" value="">
        <input type="hidden" name="jform[element]" value="lead">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
