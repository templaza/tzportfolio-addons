<?php
/*------------------------------------------------------------------------
# plg_extravote - ExtraVote Plugin
# ------------------------------------------------------------------------
# author    Joomla!Vargas
# copyright Copyright (C) 2010 joomla.vargas.co.cr. All Rights Reserved.
# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
# Websites: http://joomla.vargas.co.cr
# Technical Support:  Forum - http://joomla.vargas.co.cr/forum
-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;

if(!$this -> item || (!$this -> showEvent && !$this -> showDonate)){
    return;
}

$params = $this -> params;
$status = (int) $params -> get('tz_crt_donated_status', 0);
$goal   = isset($this -> item -> params) && is_object($this -> item -> params) && $this -> item -> params -> get('tz_crt_goal_money') !== null
    ? $this -> item -> params -> get('tz_crt_goal_money') : $params -> get('tz_crt_goal_money', 0);
?>
<?php if($this -> showEvent): ?>
    <?php echo CharityHelper::renderCountdown($this -> event, 'h5'); ?>
<?php endif; ?>
<?php if($this -> showDonate): ?>
<div class="charity">
    <div class="donate-goal">
        <?php echo CharityHelper::renderProgress($this -> donated, $goal, $this -> currency); ?>
        <?php if($status == 1): ?>
            <p class="tz-charity-status"><?php echo htmlspecialchars(Text::_('SITE_NPF_FINISHED'), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif($status == 2): ?>
            <p class="tz-charity-status"><?php echo htmlspecialchars(Text::_('SITE_NPF_PAUSE'), ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
