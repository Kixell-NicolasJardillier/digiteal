<?php

/**
 * NOTICE OF LICENSE.
 *
 * Digiteal for PrestaShop is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/afl-3.0.php
 *
 * @author    SARL KIXELL (https://kixell.fr)
 * @copyright Copyright © 2021 - SARL Kixell
 * @license   https://opensource.org/licenses/afl-3.0.php Academic Free License (AFL 3.0)
 *
 * @version   1.0.7
 */
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealLogger.php';
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealTools.php';

/**
 * Class DigitealValidationModuleFrontController.
 */
class DigitealConfirmationModuleFrontController extends ModuleFrontController
{
    /**
     * Longest time, in seconds, the buyer waits for the order once back from Digiteal.
     *
     * The order is recorded by the PAYMENT_INITIATED notification, which Digiteal sends once
     * the payment is confirmed : on the test platform it arrived 10 seconds after the buyer was
     * back, exactly when the former 10 second wait ran out. The page polls every second and
     * moves on to the order confirmation as soon as the order exists, so a longer wait only
     * matters when the notification is late.
     */
    const WAIT_SECONDS = 60;

    public $ssl = true;

    public function __construct()
    {
        $this->ajax = Tools::getIsset('ajax') && Tools::getValue('ajax') ? true : false;
        if (property_exists($this, 'display_column_left')) {
            $this->display_column_left = false;
            $this->display_column_right = version_compare(_PS_VERSION_, '1.6', '<');
        }
        parent::__construct();
    }

    public function setMedia()
    {
        parent::setMedia();

        if (method_exists($this, 'registerStylesheet')) {
            $this->registerStylesheet(
                'digiteal-front',
                'modules/digiteal/views/css/front.css',
                ['media' => 'all', 'priority' => 200]
            );
        } else {
            $this->addCSS(_MODULE_DIR_.'digiteal/views/css/front.css');
        }
    }

    public function initHeader()
    {
        parent::initHeader();
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
    }

    /**
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public function postProcess()
    {
        $digiteal_elapsed_time = self::WAIT_SECONDS;
        if ($this->ajax && Tools::getIsset('elapsed')) {
            $digiteal_elapsed_time = min(self::WAIT_SECONDS, (int) Tools::getValue('elapsed') - 1);
        }

        DigitealLogger::logInfo('[confirmation] postProcess called');
        $cart_id = (int) Tools::getValue('cart_id');
        if ($cart_id > 0) {
            $cart = new Cart($cart_id);
            DigitealLogger::logInfo('[confirmation] $cart_id = '.$cart_id);
            if (DigitealTools::isCartAccessAllowed($cart)) {
                $order_id = DigitealTools::getOrderIdByCartId($cart_id);
                $order = new Order((int) $order_id);
                DigitealLogger::logInfo('[confirmation] $order_id = '.$order_id);
                if (Validate::isLoadedObject($order) && !DigitealTools::canRevealOrderKey($cart, $order)) {
                    DigitealLogger::logInfo('[confirmation] Order '.(int) $order->id.' placed more than an hour ago, visitor not logged in : redirected to the order history');
                    DigitealTools::digitealRedirect(DigitealTools::digitealPageLink('history'), $this->ajax);
                } elseif (Validate::isLoadedObject($order)) {
                    DigitealLogger::logInfo('[confirmation] redirect order confirmation');
                    // Redirect to order confirmation
                    $query = [
                        'id_cart'   => (int) $cart->id,
                        'id_module' => (int) $this->module->id,
                        'id_order'  => (int) $order->id,
                        'key'       => $order->secure_key,
                    ];
                    $page = DigitealTools::digitealPageLink('order-confirmation', $query);
                    DigitealTools::digitealRedirect($page, $this->ajax);
                } elseif ($digiteal_elapsed_time <= 0) {
                    DigitealLogger::logWarning('[confirmation] No order for cart '.$cart_id.' after '.self::WAIT_SECONDS.' seconds : redirected to the order history');
                    DigitealTools::digitealRedirect(DigitealTools::digitealPageLink('history'), $this->ajax);
                } else { // Webhook still not called or in progress
                    DigitealLogger::logInfo('[confirmation] Order not loaded, cart_id : '.$cart_id.', start waiting ...');

                    if ($this->ajax) {
                        if (ob_get_level() > 0) {
                            ob_end_clean();
                        }
                        header('Content-Type: application/json');
                        exit(json_encode([
                            'elapsed' => $digiteal_elapsed_time,
                        ]));
                    } else {
                        $ajax_call = Context::getContext()->link->getModuleLink(
                            'digiteal',
                            'confirmation',
                            ['ajax' => true, 'elapsed' => $digiteal_elapsed_time, 'cart_id' => (int) $cart->id],
                            true
                        );
                        $digiteal_default_url_redirect = DigitealTools::digitealPageLink('history');
                        $smarty_vars = [
                            'digiteal_elapsed_time_url'     => base64_encode($ajax_call),
                            'digiteal_default_url_redirect' => base64_encode($digiteal_default_url_redirect),
                            'digiteal_elapsed_time'         => $digiteal_elapsed_time,
                            'digiteal_token'                => (string) DigitealTools::getCartToken($cart->id),
                            'digiteal_fallback_url'         => $digiteal_default_url_redirect,
                        ];
                        $this->context->smarty->assign($smarty_vars);
                        if (version_compare(_PS_VERSION_, '1.7', '>=')) {
                            $this->setTemplate('module:digiteal/views/templates/front/confirmation-1.7.tpl');
                        } else {
                            $this->setTemplate('confirmation-1.6.tpl');
                        }
                    }
                }
            } else {
                DigitealLogger::logError('[confirmation] Cart '.$cart_id.' does not belong to this visitor, or is not loaded properly');
                $page = DigitealTools::digitealPageLink('history');
                DigitealTools::digitealRedirect($page, $this->ajax);
            }
        } else {
            DigitealLogger::logError('[confirmation] cart_id does not exist');
            $page = DigitealTools::digitealPageLink('history');
            DigitealTools::digitealRedirect($page, $this->ajax);
        }
    }
}
