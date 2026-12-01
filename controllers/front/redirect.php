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
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealRest.php';
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealTools.php';
require_once _PS_MODULE_DIR_.'/digiteal/src/Classes/DigitealPaymentMethod.php';

class DigitealRedirectModuleFrontController extends ModuleFrontController
{
    /**
     * Maximum length Digiteal accepts for confirmationURL, cancelURL and errorURL.
     */
    const MAX_URL_LENGTH = 255;

    public $ssl = true;

    public function postProcess()
    {
        $cart = $this->context->cart;

        $order_page = Configuration::get('PS_ORDER_PROCESS_TYPE') ? 'order-opc' : 'order';

        // Is the cart object could be used ? If no, redirect to the corresponding page.
        $order_query = [];
        if (!Validate::isLoadedObject($cart) || $cart->nbProducts() <= 0) {
            $this->digitealRedirect($this->digitealPageLink($order_page));
        } elseif (!$cart->id_customer || !$cart->id_address_delivery || !$cart->id_address_invoice || !$this->module->active || !$this->module->checkCurrency($cart) || !$this->isModuleAllowed()) {
            if (version_compare(_PS_VERSION_, '1.7', '<') && !Configuration::get('PS_ORDER_PROCESS_TYPE')) {
                $order_query['step'] = 3;
                if (version_compare(_PS_VERSION_, '1.5.1', '<')) {
                    $order_query['cgv'] = 1;
                    $order_query['id_carrier'] = $cart->id_carrier;
                }
                $this->digitealRedirect($this->digitealPageLink($order_page, $order_query));
            }
            $this->digitealRedirect($this->digitealPageLink($order_page));
        }

        $endpoint = DigitealRest::getEndPoint().'/api/v1/payment-request/pay-button/execute';
        $orderTotal = $cart->getOrderTotal(true, Cart::BOTH);
        $digitealAmountInCents = (int) round((float) $orderTotal * 100);

        $cancelUrl = Context::getContext()->link->getPageLink($order_page);
        $confirmationURL = Context::getContext()->link->getModuleLink('digiteal', 'confirmation', DigitealTools::getCartQuery($cart), true);
        if (strlen($confirmationURL) > self::MAX_URL_LENGTH) {
            DigitealLogger::logWarning('[redirect] confirmationURL exceeds '.self::MAX_URL_LENGTH.' characters, sent without its token : the buyer will be recognized by the session only');
            $confirmationURL = Context::getContext()->link->getModuleLink('digiteal', 'confirmation', ['cart_id' => (int) $cart->id], true);
        }
        $errorUrl = Context::getContext()->link->getModuleLink('digiteal', 'error', ['cart_id' => (int) $cart->id], true);

        $iso_code = $this->context->language->iso_code;

        $paymentMethod = Tools::getValue('paymentMethod', false);
        $params = [
            'multiple'        => 'true',
            'requesterVAT'    => Configuration::get('KD_VATNUMBER'),
            'amountInCents'   => $digitealAmountInCents,
            'iban'            => Configuration::get('KD_SELECTEDIBAN'),
            'language'        => strtoupper($iso_code),
            'remittanceInfo'  => 'cart-'.$cart->id,
            'cancelURL'       => $cancelUrl,
            'confirmationURL' => $confirmationURL,
            'errorURL'        => $errorUrl,
        ];

        if (is_string($paymentMethod) && in_array(strtoupper($paymentMethod), DigitealPaymentMethod::getMethods(), true)) {
            $params['paymentMethod'] = strtoupper($paymentMethod);
        }

        $endpoint .= '?'.http_build_query($params);

        // If redirect to payment gateway failed, then redirect to order page
        if (!$this->digitealRedirect($endpoint, true)) {
            $this->digitealRedirect($this->digitealPageLink($order_page));
        }
    }

    /**
     * Is the module offered to this customer, as the core decides from its country, group and
     * currency restrictions ?
     *
     * The payment options already hide it otherwise : this stops a request crafted by hand.
     *
     * @return bool
     */
    private function isModuleAllowed()
    {
        foreach (Module::getPaymentModules() as $module) {
            if (isset($module['name']) && $module['name'] === $this->module->name) {
                return true;
            }
        }

        return false;
    }

    /**
     * Redirect to corresponding url or follow redirections and then redirect.
     *
     * @param      $url
     * @param bool $followLocation
     *
     * @return false
     */
    private function digitealRedirect($url, $followLocation = false)
    {
        if ($followLocation) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Linux; Android 7.0; SM-G892A Build/NRD90M; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/60.0.3112.107 Mobile Safari/537.36');
            $response = curl_exec($ch);
            $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }
            $headers = is_string($response) ? $this->getHeadersFromCurl(substr($response, 0, $headerSize)) : [];
            if (isset($headers['location']) && $this->isSafeRedirect($headers['location'])) {
                DigitealLogger::logInfo('[redirect] '.$headers['location']);
                Tools::redirect($headers['location']);
            } else {
                Tools::redirect($url);
            }
        } else {
            Tools::redirect($url);
        }

        return false;
    }

    /**
     * @param $respHeaders
     *
     * @return array
     */
    private function getHeadersFromCurl($respHeaders)
    {
        $headers = [];
        $headerText = substr($respHeaders, 0, strpos($respHeaders, "\r\n\r\n"));
        foreach (explode("\r\n", $headerText) as $i => $line) {
            if ($i === 0) {
                $headers['http_code'] = $line;
            } else {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
            }
        }

        return $headers;
    }

    /**
     * Only an absolute HTTPS URL returned by Digiteal is followed.
     *
     * @param string $url
     *
     * @return bool
     */
    private function isSafeRedirect($url)
    {
        return is_string($url) && 1 === preg_match('~^https://[^\s/?#@]+([/?#][^\s]*)?$~i', $url);
    }

    /**
     * Generate the URL depending on the controller and query.
     *
     * @param string $controller
     * @param array  $query
     *
     * @return string
     */
    private function digitealPageLink($controller, $query = [])
    {
        $url = Context::getContext()->link->getPageLink($controller, true);
        if (count($query) > 0) {
            $url .= (false === strpos($url, '?') ? '?' : '&').http_build_query($query);
        }

        return $url;
    }
}
