<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

if(!$this -> attachments){
    return;
}

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<ul class="tz-attachments attachments">
    <?php foreach($this -> attachments as $attachment){
        $value  = $attachment -> value;
        $title  = $value -> title !== '' ? $value -> title : $value -> file_name;
        $size   = AttachmentHelper::size($value -> file_size);
        ?>
    <li class="tz-attachments__item">
        <a class="tz-attachments__link" href="<?php echo $esc($attachment -> link); ?>" rel="nofollow"<?php
            echo $value -> title_attrib !== '' ? ' title="' . $esc($value -> title_attrib) . '"' : ''; ?>>
            <?php if($this -> showIcon){ ?>
            <span class="tz-attachments__type" aria-hidden="true"><?php echo $esc(strtoupper(AttachmentHelper::extension($value -> file_name))); ?></span>
            <?php } ?>
            <span class="tz-attachments__title"><?php echo $esc($title); ?></span>
        </a>
        <?php if($size !== '' || $this -> showHits){ ?>
        <span class="tz-attachments__meta hit"><?php
            echo $esc($size);
            if($this -> showHits){
                echo ($size !== '' ? ' ' : '') . $esc(Text::sprintf($value -> hits == 1 ? 'PLG_CONTENT_ATTACHMENT_DOWNLOAD_1'
                    : 'PLG_CONTENT_ATTACHMENT_DOWNLOAD_N', $value -> hits));
            } ?></span>
        <?php } ?>
    </li>
    <?php } ?>
</ul>
