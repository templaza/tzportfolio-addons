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

// No direct access.
defined('_JEXEC') or die;

if($item   = $this -> item){
    if(isset($this -> quote) && $quote   = $this -> quote){
        $params = $this -> params;
        ?>
    <div class="TzQuote uk-card-body">
        <blockquote cite="#">
            <?php if($params -> get('show_quote_text',1)):?>
                <p class="uk-margin-small-bottom"><?php echo $quote -> text;?></p>
            <?php endif;?>
            <?php if($params -> get('show_quote_author',1)):?>
                <footer><?php echo $quote -> author;?></footer>
            <?php endif;?>
        </blockquote>
    </div>
<?php } } ?>