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
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

if(!$this -> item || (!$this -> showEvent && !$this -> showDonate)){
    return;
}

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$item       = $this -> item;
$params     = $this -> params;
$itemParams = isset($item -> params) && is_object($item -> params) ? $item -> params : $params;
$currency   = $this -> currency;
$id         = 'tz-charity-' . (int) $item -> id;
$status = (int) $params -> get('tz_crt_donated_status', 0);
$goal   = isset($this -> item -> params) && is_object($this -> item -> params) && $this -> item -> params -> get('tz_crt_goal_money') !== null
    ? $this -> item -> params -> get('tz_crt_goal_money') : $params -> get('tz_crt_goal_money', 0);

// Donations go straight to PayPal; PayPal then tells the site about the payment (IPN), which is what gets recorded
$paypalEmail    = trim((string) $params -> get('paypalEmail', ''));
$canDonate      = $this -> showDonate && $status == 0 && $this -> addonId && MailHelper::isEmailAddress($paypalEmail);

if($canDonate){
    $paypalUrl  = $params -> get('paypalTest', 0) ? 'https://www.sandbox.paypal.com/cgi-bin/webscr' : 'https://www.paypal.com/cgi-bin/webscr';
    $returnUrl  = Route::_(RouteHelper::getArticleRoute($item -> slug, $item -> catslug ?? $item -> catid), false, Route::TLS_IGNORE, true);
    $notifyUrl  = Uri::root() . 'index.php?option=com_tz_portfolio&view=addon&addon_id=' . (int) $this -> addonId
        . '&addon_task=donate.notification';

    $amounts    = array();
    foreach(explode(',', (string) $itemParams -> get('tz_crt_amounts', '')) as $amount){
        if(is_numeric(trim($amount)) && (float) $amount > 0){
            $amounts[]  = round((float) $amount, 2);
        }
    }
    $amounts    = array_values(array_unique($amounts));
    $custom     = (bool) $itemParams -> get('tz_crt_ct_amounts', $params -> get('tz_crt_ct_amounts', 1)) || !count($amounts);
}
?>
<div id="<?php echo $id; ?>" class="portfolio_cause detail tz-charity">
    <?php if($this -> showEvent): ?>
        <?php echo CharityHelper::renderCountdown($this -> event, 'h3'); ?>
    <?php endif; ?>
    <?php if($this -> showDonate): ?>
    <div class="charity">
        <div class="donate-goal">
            <?php echo CharityHelper::renderProgress($this -> donated, $goal, $currency); ?>
            <?php if($status == 1): ?>
                <p class="tz-charity-status"><?php echo $esc(Text::_('SITE_NPF_FINISHED')); ?></p>
            <?php elseif($status == 2): ?>
                <p class="tz-charity-status"><?php echo $esc(Text::_('SITE_NPF_PAUSE')); ?></p>
            <?php elseif($canDonate): ?>
                <button type="button" class="btn btn-primary tz-charity-open" data-tz-charity-open="<?php echo $id; ?>-dialog"><?php echo $esc(Text::_('SITE_BUTTON_DONATE_THIS_CAUSE')); ?></button>
            <?php endif; ?>
        </div>
        <?php if($canDonate): ?>
        <dialog id="<?php echo $id; ?>-dialog" class="tz-charity-dialog tz-form-donate" aria-labelledby="<?php echo $id; ?>-title">
            <form action="<?php echo $esc($paypalUrl); ?>" method="post" class="tz-charity-form" data-tz-charity-form novalidate>
                <div class="tz-charity-dialog-header">
                    <h3 id="<?php echo $id; ?>-title" class="tz-charity-dialog-title"><?php echo $esc($item -> title); ?></h3>
                    <button type="button" class="btn-close" data-tz-charity-close aria-label="<?php echo $esc(Text::_('JCLOSE')); ?>"></button>
                </div>
                <p class="desc-specify"><?php echo $esc(Text::_('SITE_DESC_PLEASE_SPECIFY_DONATE')); ?></p>
                <div class="choose-item">
                    <?php foreach($amounts as $i => $amount): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="amount_check" id="<?php echo $id; ?>-amount-<?php echo $i; ?>" value="<?php echo $esc($amount); ?>">
                        <label class="form-check-label" for="<?php echo $id; ?>-amount-<?php echo $i; ?>"><?php echo $esc(CharityHelper::money($amount, $currency)); ?></label>
                    </div>
                    <?php endforeach; ?>
                    <?php if($custom): ?>
                    <div class="mt-2">
                        <label class="visually-hidden" for="<?php echo $id; ?>-custom"><?php echo $esc(Text::_('ADDON_NONPROFIT_ARTICLE_AMOUNTS_CUSTOM')); ?></label>
                        <input id="<?php echo $id; ?>-custom" name="amount_custom" type="text" inputmode="decimal" autocomplete="off"
                               class="form-control donate-form-text-input" placeholder="<?php echo $esc(Text::_('SITE_DESC_PLEASE_AMOUNT_DONATE_CUSTOM')); ?>">
                    </div>
                    <?php endif; ?>
                </div>
                <p class="tz-charity-error text-danger" data-tz-charity-error role="alert" hidden
                   data-select="<?php echo $esc(Text::_('SITE_DESC_PLEASE_SELECT_AMOUNT_DONATE')); ?>"
                   data-number="<?php echo $esc(Text::_('SITE_DONATE_ONLY_NUMBER')); ?>"></p>
                <div class="mt-3">
                    <button class="btn btn-primary" type="submit"><?php echo $esc(Text::_('PLG_CRT_DONATE_NOW')); ?></button>
                </div>
                <input type="hidden" name="cmd" value="_donations">
                <input type="hidden" name="business" value="<?php echo $esc($paypalEmail); ?>">
                <input type="hidden" name="amount" value="">
                <input type="hidden" name="item_name" value="<?php echo $esc($item -> title); ?>">
                <input type="hidden" name="item_number" value="<?php echo (int) $item -> id; ?>">
                <input type="hidden" name="currency_code" value="<?php echo $esc($currency -> code); ?>">
                <input type="hidden" name="no_shipping" value="1">
                <input type="hidden" name="charset" value="utf-8">
                <input type="hidden" name="notify_url" value="<?php echo $esc($notifyUrl); ?>">
                <input type="hidden" name="return" value="<?php echo $esc($returnUrl); ?>">
                <input type="hidden" name="cancel_return" value="<?php echo $esc($returnUrl); ?>">
            </form>
        </dialog>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
