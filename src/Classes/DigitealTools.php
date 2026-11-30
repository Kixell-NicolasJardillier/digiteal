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
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('DigitealTools', false)) {
    class DigitealTools
    {
        /**
         * Name of the query parameter carrying the token returned by getCartToken().
         */
        const CART_TOKEN = 'digiteal_token';

        /**
         * @param      $key
         * @param      $array
         * @param null $default
         *
         * @return int|mixed|null
         */
        public static function findInArray($key, $array, $default = null)
        {
            if (is_array($array) && key_exists($key, $array)) {
                if (is_bool($array[$key])) {
                    return $array[$key] ? 1 : 0;
                } else {
                    return $array[$key];
                }
            }

            return $default;
        }

        /**
         * @param $data
         *
         * @return bool
         */
        public static function checkWebhookPaymentInitiated($data)
        {
            $error = false;
            $keys = ['paymentRequestInformation', 'paymentStatus', 'paymentMethod', 'bankTransactionID'];
            $priKeys = ['paymentID', 'remittanceInfo', 'currency'];
            if (!is_array($data)) {
                $error = true;
            } else {
                foreach ($keys as $key) {
                    if (!array_key_exists($key, $data)) {
                        $error = true;
                        break;
                    } else {
                        if ($key === 'paymentStatus' && $data[$key] !== 'INITIATED') {
                            $error = true;
                            break;
                        }
                    }
                }

                if (!$error) {
                    if (!is_array($data['paymentRequestInformation'])) {
                        $error = true;
                    } else {
                        foreach ($priKeys as $priKey) {
                            if (!array_key_exists($priKey, $data['paymentRequestInformation'])) {
                                $error = true;
                                break;
                            }
                        }
                    }
                }
            }

            return !$error;
        }

        /**
         * @param $data
         *
         * @return bool
         */
        public static function checkWebhookPaymentInitiationError($data)
        {
            $error = false;
            $keys = ['paymentRequestInformation', 'paymentStatus', 'paymentMethod', 'bankTransactionID', 'errorMessage'];
            $priKeys = ['paymentID', 'remittanceInfo', 'currency'];
            if (!is_array($data)) {
                $error = true;
            } else {
                foreach ($keys as $key) {
                    if (!array_key_exists($key, $data)) {
                        $error = true;
                        break;
                    } else {
                        if ($key === 'paymentStatus' && $data[$key] !== 'INITIATION_ERROR') {
                            $error = true;
                            break;
                        }
                    }
                }
                if (!$error) {
                    if (!is_array($data['paymentRequestInformation'])) {
                        $error = true;
                    } else {
                        foreach ($priKeys as $priKey) {
                            if (!array_key_exists($priKey, $data['paymentRequestInformation'])) {
                                $error = true;
                                break;
                            }
                        }
                    }
                }
            }

            return !$error;
        }

        /**
         * Retrieve the id of the order placed for a cart, whatever the Prestashop version.
         *
         * Order::getOrderByCartId() is the only one available on 1.5/1.6 and was removed in
         * Prestashop 9.0; Order::getIdByCartId() only exists as from 1.7. Both return the order
         * id, or false when the cart has no order yet.
         *
         * @param int $cartId
         *
         * @return int|false
         */
        public static function getOrderIdByCartId($cartId)
        {
            if (method_exists('Order', 'getIdByCartId')) {
                return Order::getIdByCartId((int) $cartId);
            }

            return Order::getOrderByCartId((int) $cartId);
        }

        /**
         * Unguessable token binding a Digiteal return URL to one cart.
         *
         * Built from _COOKIE_KEY_, which is unique per shop and never leaves the server, so the
         * token cannot be forged from the outside while it stays stable for the whole payment.
         * It allows the confirmation pages to recognize the buyer even when the browser does not
         * send the shop cookie back, which happens when the shop serves its cookies with
         * SameSite=Strict : the customer then comes back from digiteal.eu without any session.
         *
         * @param int $cartId
         *
         * @return string|false False when _COOKIE_KEY_ is unavailable
         */
        public static function getCartToken($cartId)
        {
            if (!defined('_COOKIE_KEY_') || !_COOKIE_KEY_) {
                return false;
            }

            return hash_hmac('sha256', 'digiteal-cart-'.(int) $cartId, _COOKIE_KEY_);
        }

        /**
         * May the current request be told which order was created for that cart ?
         *
         * The confirmation pages hand over the order id and its secure key, and Prestashop then
         * accepts that pair on order-confirmation and on pdf-invoice without any session. Worse,
         * the secure key of an order is the secure key of the customer, shared by every order
         * they ever placed and never rotated. Cart ids being sequential, these pages must answer
         * the buyer only : the customer logged in the current context, or a request carrying the
         * token built for that very cart.
         *
         * @param CartCore $cart
         *
         * @return bool
         */
        public static function isCartAccessAllowed($cart)
        {
            if (!Validate::isLoadedObject($cart)) {
                return false;
            }

            $context = Context::getContext();
            $customerId = isset($context->customer) ? (int) $context->customer->id : 0;
            if ($customerId > 0 && (int) $cart->id_customer === $customerId) {
                return true;
            }

            $expected = self::getCartToken($cart->id);
            if (false === $expected) {
                return false;
            }

            $given = Tools::getValue(self::CART_TOKEN);

            return is_string($given) && '' !== $given && hash_equals($expected, $given);
        }

        /**
         * Query parameters identifying a cart on the digiteal/confirmation front controller.
         *
         * @param CartCore $cart
         * @param array    $query Extra parameters merged before the token
         *
         * @return array
         */
        public static function getCartQuery($cart, $query = [])
        {
            $query['cart_id'] = (int) $cart->id;

            $token = self::getCartToken($cart->id);
            if (false !== $token) {
                $query[self::CART_TOKEN] = $token;
            }

            return $query;
        }

        /**
         * Due to problems in some version of Prestashop, let's try to rebuild the context depending on the cart object.
         *
         * @param CartCore $cart
         * @param bool     $initController Instantiate and initialize a FrontController. Required when
         *                                 called from a standalone script (the legacy webhook entry
         *                                 points), but must be false when already running inside a
         *                                 front controller : the dispatcher has already initialized
         *                                 one, and initializing a second one would replay the SSL,
         *                                 maintenance and geolocation checks.
         *
         * @throws PrestaShopDatabaseException
         * @throws PrestaShopException
         */
        public static function buildPrestashopContext($cart, $initController = true)
        {
            if (isset($cart->id_shop)) {
                $_GET['id_shop'] = $cart->id_shop;
                Context::getContext()->shop = Shop::initialize();
            }
            if ($initController) {
                $controller = new FrontController();
                $controller->init();
                Context::getContext()->controller = $controller;
            }
            Context::getContext()->customer = new Customer((int) $cart->id_customer);
            Context::getContext()->customer->logged = 1;
            Context::getContext()->cart = $cart = new Cart((int) $cart->id);
            $address = new Address((int) $cart->id_address_invoice);
            Context::getContext()->country = new Country((int) $address->id_country);
            Context::getContext()->language = new Language((int) $cart->id_lang);
            Context::getContext()->currency = new Currency((int) $cart->id_currency);
            Context::getContext()->link = new Link();
        }

        /**
         * @param $cart
         *
         * @return string
         */
        public static function getOrderPageFromCart($cart)
        {
            $order_page = Configuration::get('PS_ORDER_PROCESS_TYPE') ? 'order-opc' : 'order';
            $order_query = [];
            if (!Validate::isLoadedObject($cart) || $cart->nbProducts() <= 0) {
                $order_page = self::digitealPageLink($order_page);
            } elseif (!$cart->id_customer || !$cart->id_address_delivery || !$cart->id_address_invoice) {
                if (version_compare(_PS_VERSION_, '1.7', '<') && !Configuration::get('PS_ORDER_PROCESS_TYPE')) {
                    $order_query['step'] = 3;
                    if (version_compare(_PS_VERSION_, '1.5.1', '<')) {
                        $order_query['cgv'] = 1;
                        $order_query['id_carrier'] = $cart->id_carrier;
                    }
                    $order_page = self::digitealPageLink($order_page, $order_query);
                }
            }

            return self::digitealPageLink($order_page);
        }

        /**
         * @param       $controller
         * @param array $query
         *
         * @return string
         */
        public static function digitealPageLink($controller, $query = [])
        {
            $url = Context::getContext()->link->getPageLink($controller, true);
            if (count($query) > 0) {
                $url .= '?'.http_build_query($query);
            }

            return $url;
        }

        /**
         * @param       $url
         * @param false $ajax
         */
        public static function digitealRedirect($url, $ajax = false)
        {
            if ($ajax) {
                $link = Context::getContext()->link;
                $base_uri = __PS_BASE_URI__;

                if (strpos($url, 'http://') === false && strpos($url, 'https://') === false && $link) {
                    if (strpos($url, $base_uri) === 0) {
                        $url = substr($url, strlen($base_uri));
                    }
                    if (strpos($url, 'index.php?controller=') !== false && strpos($url, 'index.php/') == 0) {
                        $url = substr($url, strlen('index.php?controller='));
                        if (Configuration::get('PS_REWRITING_SETTINGS')) {
                            $url = Tools::strReplaceFirst('&', '?', $url);
                        }
                    }

                    $explode = explode('?', $url);
                    // don't use ssl if url is home page
                    // used when logout for example
                    $use_ssl = !empty($url);
                    $url = $link->getPageLink($explode[0], $use_ssl);
                    if (isset($explode[1])) {
                        $url .= '?'.$explode[1];
                    }
                }

                ob_end_clean();
                header('Content-Type: application/json');
                exit(json_encode([
                    'redirect' => $url,
                ]));
            } else {
                Tools::redirect($url);
            }
        }
    }
}
