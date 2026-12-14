<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Log\Log;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;

defined('_JEXEC') or die;

/**
 * Receives PayPal's Instant Payment Notification (IPN) for a donation.
 *
 * Anybody can post to this address, so nothing is recorded before PayPal itself confirms the message
 * and the payment matches this site: receiver, currency, article and a transaction not seen before.
 */
class DonateController extends AddOnController {

    protected const VERIFY_LIVE     = 'https://ipnpb.paypal.com/cgi-bin/webscr';
    protected const VERIFY_SANDBOX  = 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr';

    public function notification() {
        $app    = Factory::getApplication();

        if(strtoupper($this -> input -> getMethod()) !== 'POST'){
            $this -> finish(405);
        }

        $raw    = (string) file_get_contents('php://input');
        if($raw === '' || strlen($raw) > 65536){
            $this -> finish(400);
        }

        $addon  = AddonHelper::getPluginById($this -> input -> getInt('addon_id'));
        if(!$addon || $addon -> type != 'content' || $addon -> name != 'charity'){
            $this -> finish(404);
        }

        $params     = new Registry($addon -> params);
        $sandbox    = (bool) $params -> get('paypalTest', 0);
        $business   = strtolower(trim((string) $params -> get('paypalEmail', '')));

        // 1. PayPal confirms that it sent exactly this message
        try {
            $response   = HttpFactory::getHttp() -> post($sandbox ? self::VERIFY_SANDBOX : self::VERIFY_LIVE,
                'cmd=_notify-validate&' . $raw,
                array('Content-Type' => 'application/x-www-form-urlencoded', 'User-Agent' => 'TZ-Portfolio-Charity-IPN', 'Connection' => 'close'),
                30);
        } catch (\Exception $e) {
            // PayPal sends the notification again later
            $this -> log('PayPal could not be reached to verify a notification: ' . $e -> getMessage());
            $this -> finish(503);
        }

        if((int) $response -> code !== 200 || trim((string) $response -> body) !== 'VERIFIED'){
            $this -> log('A donation notification was not confirmed by PayPal.');
            $this -> finish(400);
        }

        // 2. The payment is a completed donation to this site
        parse_str($raw, $payment);

        $get    = static function($name) use ($payment){
            return isset($payment[$name]) && is_scalar($payment[$name]) ? trim((string) $payment[$name]) : '';
        };

        $currency   = CharityHelper::getCurrency($addon -> id);
        $articleId  = (int) $get('item_number');
        $amount     = $get('mc_gross');
        $txnId      = $get('txn_id');

        if($get('payment_status') !== 'Completed'){
            // Pending, refunded...: nothing to record
            $this -> finish(200);
        }

        if($business === '' || (strtolower($get('receiver_email')) !== $business && strtolower($get('business')) !== $business)
            || (!$sandbox && $get('test_ipn') === '1')
            || strtoupper($get('mc_currency')) !== $currency -> code
            || !is_numeric($amount) || (float) $amount <= 0
            || !preg_match('/^[A-Za-z0-9]{6,64}$/D', $txnId)
            || $articleId <= 0){
            $this -> log('A verified PayPal notification did not match this site (receiver, currency, amount or article).');
            $this -> finish(200);
        }

        // 3. Record it once
        $model  = $this -> getModel('Donate');
        if(!$model || !$model -> articleExists($articleId)){
            $this -> log('A donation was paid for an article that does not exist: ' . $articleId);
            $this -> finish(200);
        }

        if(!$model -> donationExists($addon -> id, $txnId)
            && !$model -> saveDonation($addon -> id, $articleId, array(
                'txn_id'        => $txnId,
                'mc_gross'      => number_format((float) $amount, 2, '.', ''),
                'mc_currency'   => $currency -> code,
                'payer_email'   => filter_var($get('payer_email'), FILTER_VALIDATE_EMAIL) ? $get('payer_email') : '',
                'first_name'    => strip_tags($get('first_name')),
                'last_name'     => strip_tags($get('last_name')),
                'payment_date'  => strip_tags($get('payment_date')),
                'item_number'   => $articleId,
                'test'          => $sandbox ? 1 : 0,
            ))){
            // Ask PayPal to send it again
            $this -> log('A donation could not be saved: ' . $txnId);
            $this -> finish(500);
        }

        $this -> finish(200);
    }

    protected function log($message){
        Log::addLogger(array('text_file' => 'tz_portfolio_charity.php'), Log::ALL, array('tz_portfolio_charity'));
        Log::add($message, Log::WARNING, 'tz_portfolio_charity');
    }

    protected function finish($code){
        $app    = Factory::getApplication();

        $app -> setHeader('Status', (string) $code, true);
        $app -> setHeader('Content-Type', 'text/plain; charset=utf-8', true);
        $app -> sendHeaders();
        $app -> close();
    }
}
