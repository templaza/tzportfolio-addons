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
    <main class="tz-proof__gate">
        <p class="tz-proof__brand">
            <?php if ($this->logo !== '') { ?>
            <img src="<?php echo SafeContent::escape($this->logo); ?>" alt="<?php echo SafeContent::escape($this->site); ?>">
            <?php } else { echo SafeContent::escape($this->site); } ?>
        </p>
        <h1><?php echo SafeContent::escape($this->title); ?></h1>
        <?php if ($this->error !== '') { ?>
        <p class="tz-proof__message tz-proof__message--error" role="alert"><?php echo SafeContent::escape($this->error); ?></p>
        <?php } ?>
        <?php if ($this->gate === 'password') { ?>
        <form action="<?php echo SafeContent::escape(GalleryHelper::url($gallery, 'open')); ?>" method="post">
            <label for="tz-proof-password"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_PASSWORD_ASK'); ?></label>
            <input type="password" id="tz-proof-password" name="password" required autofocus autocomplete="current-password">
            <button type="submit" class="tz-proof__button"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_OPEN'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
        <?php } else { ?>
        <p><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_GATE_' . strtoupper($this->gate)); ?></p>
        <?php } ?>
    </main>
</body>
</html>
