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
 * @version   1.0.6
 */
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealLogger.php';
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealTools.php';

/**
 * Class DigitealValidationModuleFrontController.
 */
class DigitealValidationModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    /**
     * @throws PrestaShopDatabaseException
     * @throws PrestaShopException
     */
    public function postProcess()
    {
        DigitealLogger::logInfo('[validation] postProcess called');
        $cart_id = (int) Tools::getValue('cart_id');
        if ($cart_id > 0) {
            DigitealLogger::logInfo('[validation] $cart_id = '.$cart_id);
            $cart = new Cart($cart_id);
            if (DigitealTools::isCartAccessAllowed($cart)) {
                $order_id = DigitealTools::getOrderIdByCartId($cart_id);
                $order = new Order((int) $order_id);
                if (Validate::isLoadedObject($order)) {
                    // Redirect to order confirmation
                    Tools::redirect('index.php?controller=order-confirmation&id_cart='.(int) $cart->id.'&id_module='.(int) $this->module->id.'&id_order='.(int) $order->id.'&key='.$order->secure_key);
                } else {
                    DigitealLogger::logError('[validation] Order not loaded properly, cart_id : '.$cart_id.', $order_id : '.$order_id);
                }
            } else {
                DigitealLogger::logError('[validation] Cart '.$cart_id.' does not belong to this visitor, or is not loaded properly');
            }
        } else {
            DigitealLogger::logError('[validation] cart_id does not exist');
        }
        Tools::redirect('index.php?controller=history');
    }
}
