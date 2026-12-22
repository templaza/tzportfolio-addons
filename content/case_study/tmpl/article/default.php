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

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Case_study\Extension\SafeContent;

if (!$this->data) {
    return;
}

$data  = $this->data;
$facts = array_filter(array_intersect_key($data, array_flip(SafeContent::FACTS)), 'strlen');
$parts = array_filter(array_intersect_key($data, array_flip(SafeContent::PARTS)), 'strlen');
?>
<section class="tz-casestudy tz-casestudy--<?php echo $this->style; ?>">
    <div class="tz-casestudy__inner">
        <?php if ($facts || $data['link'] !== '') { ?>
        <div class="tz-casestudy__aside">
            <?php if ($facts) { ?>
            <dl class="tz-casestudy__facts">
                <?php foreach ($facts as $key => $value) { ?>
                <div class="tz-casestudy__fact">
                    <dt><?php echo Text::_('PLG_CONTENT_CASE_STUDY_' . strtoupper($key) . '_LABEL'); ?></dt>
                    <dd><?php echo SafeContent::escape($value); ?></dd>
                </div>
                <?php } ?>
            </dl>
            <?php } ?>
            <?php if ($data['link'] !== '') { ?>
            <a class="tz-casestudy__link" href="<?php echo SafeContent::escape($data['link']); ?>" target="_blank" rel="noopener"><?php
                echo SafeContent::escape($data['link_text'] !== '' ? $data['link_text'] : Text::_('PLG_CONTENT_CASE_STUDY_VISIT')); ?><span class="visually-hidden"> (<?php
                echo Text::_('PLG_CONTENT_CASE_STUDY_NEW_WINDOW'); ?>)</span></a>
            <?php } ?>
        </div>
        <?php } ?>
        <?php if ($data['metrics']) { ?>
        <ul class="tz-casestudy__metrics">
            <?php foreach ($data['metrics'] as $metric) { ?>
            <li class="tz-casestudy__metric">
                <strong class="tz-casestudy__number"><?php echo SafeContent::escape($metric['value']); ?></strong>
                <?php if ($metric['label'] !== '') { ?>
                <span class="tz-casestudy__label"><?php echo SafeContent::escape($metric['label']); ?></span>
                <?php } ?>
            </li>
            <?php } ?>
        </ul>
        <?php } ?>
        <?php if ($parts) { ?>
        <div class="tz-casestudy__story">
            <?php foreach ($parts as $key => $html) { ?>
            <div class="tz-casestudy__part tz-casestudy__part--<?php echo $key; ?>">
                <h3 class="tz-casestudy__heading"><?php echo Text::_('PLG_CONTENT_CASE_STUDY_' . strtoupper($key) . '_LABEL'); ?></h3>
                <div class="tz-casestudy__text"><?php echo $html; ?></div>
            </div>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
</section>
