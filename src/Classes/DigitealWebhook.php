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
if (!defined('_PS_VERSION_')) {
    exit;
}

if (!class_exists('DigitealWebhook', false)) {
    /**
     * Shared handling of the Digiteal webhooks.
     *
     * The very same code is reached through two routes :
     *  - the module front controllers (digiteal/notify and digiteal/notifyerror), used since 1.0.5
     *    and mandatory as from Prestashop 9 which forbids direct access to .php files of modules ;
     *  - the legacy entry points at the root of the module (validation.php and error.php), kept so
     *    that shops registered before 1.0.5 keep working until their webhooks are registered again.
     */
    class DigitealWebhook
    {
        /**
         * Answer Digiteal once a notification has been handled, then stop.
         *
         * The body is the same whatever the outcome : telling which check failed would let anybody
         * probe which carts exist, which already have an order and what they amount to. The
         * outcome goes to the module log instead.
         *
         * @param string $route
         * @param string $outcome
         */
        public static function respond($route, $outcome)
        {
            DigitealLogger::logInfo('['.$route.'] '.$outcome);
            if (!headers_sent()) {
                header('Content-Type: text/plain; charset=utf-8');
            }

            exit('OK');
        }

        /**
         * Read and decode the JSON body sent by Digiteal.
         *
         * @return array|null Decoded payload, null when the body is missing or not valid JSON
         */
        private static function readPayload()
        {
            try {
                $payload = file_get_contents('php://input');
            } catch (Exception $e) {
                DigitealLogger::logError('[webhook] Cannot read body : '.$e->getMessage());

                return null;
            }

            if (!is_string($payload) || $payload === '') {
                DigitealLogger::logError('[webhook] Empty body');

                return null;
            }

            $decoded = json_decode($payload, true);
            if (!is_array($decoded)) {
                DigitealLogger::logError('[webhook] Body is not a valid JSON object ('.strlen($payload).' bytes)');

                return null;
            }

            return $decoded;
        }

        /**
         * Identifiers of a notification, for the log.
         *
         * The payload also carries the name and the bank account of the payer, which have no
         * business in a log file.
         *
         * @param mixed $payload
         *
         * @return string
         */
        private static function describe($payload)
        {
            $parts = [];
            $information = DigitealTools::findInArray('paymentRequestInformation', $payload, []);
            foreach (['paymentStatus' => $payload, 'paymentMethod' => $payload, 'paymentID' => $information, 'remittanceInfo' => $information, 'requestorVAT' => $information, 'currency' => $information, 'amountInCents' => $information] as $key => $source) {
                $value = DigitealTools::findInArray($key, $source);
                $parts[] = $key.'='.(is_scalar($value) ? substr(preg_replace('#[^A-Za-z0-9._:/+=-]#', '', (string) $value), 0, 64) : gettype($value));
            }

            return implode(', ', $parts);
        }

        /**
         * Extract the cart id carried by the remittance info ("cart-<id>").
         *
         * @param array $payload
         *
         * @return int|false
         */
        private static function getCartId($payload)
        {
            $remittanceInfo = DigitealTools::findInArray(
                'remittanceInfo',
                DigitealTools::findInArray('paymentRequestInformation', $payload, [])
            );

            if (!is_string($remittanceInfo)) {
                return false;
            }

            $remittanceInfo = explode('-', $remittanceInfo);
            if (count($remittanceInfo) !== 2 || $remittanceInfo[0] !== 'cart') {
                return false;
            }

            return (int) $remittanceInfo[1];
        }

        /**
         * Handle a PAYMENT_INITIATED notification : create the order when it does not exist yet.
         *
         * @param bool $initController Build a FrontController while rebuilding the context. Must be
         *                             false when already running inside a front controller.
         *
         * @throws PrestaShopDatabaseException
         * @throws PrestaShopException
         *
         * @return string Human readable outcome, meant for the (hidden) response body
         */
        public static function handlePaymentInitiated($initController = true)
        {
            $payload = self::readPayload();
            if (null === $payload) {
                return 'Invalid body';
            }

            if (!DigitealTools::checkWebhookPaymentInitiated($payload)) {
                DigitealLogger::logError('[webhook] Check data from payment initiated failed : '.self::describe($payload));

                return 'Check data from payment initiated failed';
            }

            $cart_id = self::getCartId($payload);
            if (false === $cart_id) {
                DigitealLogger::logError('[webhook] Cannot retrieve cart id from remittance info : '.self::describe($payload));

                return 'Cannot retrieve cart id from remittance info';
            }

            $requestor_vat = self::normalizeVatNumber(DigitealTools::findInArray('requestorVAT', $payload['paymentRequestInformation']));
            $shop_vat = self::normalizeVatNumber(Configuration::get('KD_VATNUMBER'));
            if ('' !== $requestor_vat && '' !== $shop_vat && $requestor_vat !== $shop_vat) {
                DigitealLogger::logError('[webhook] Notification for cart '.$cart_id.' issued for another company ('.$requestor_vat.')');

                return 'Notification issued for another company';
            }

            $cart = new Cart($cart_id);
            if (!Validate::isLoadedObject($cart)) {
                DigitealLogger::logError('[webhook] Cart '.$cart_id.' not loaded properly');

                return 'Cart not loaded properly';
            }

            if ($cart->nbProducts() <= 0) {
                DigitealLogger::logError('[webhook] Cart '.$cart_id.' has no products');

                return 'Cart has no products';
            }

            $cart_customer = new Customer((int) $cart->id_customer);
            if (!Validate::isLoadedObject($cart_customer) || '' === (string) $cart_customer->secure_key) {
                DigitealLogger::logError('[webhook] Cart '.$cart_id.' has no valid customer');

                return 'Cart has no valid customer';
            }

            try {
                DigitealTools::buildPrestashopContext($cart, $initController);
            } catch (Exception $e) {
                DigitealLogger::logError('[webhook] Exception to build Prestashop context : '.$e->getMessage());

                return 'Exception to build Prestashop context: '.$e->getMessage();
            }

            $locked = DigitealTools::lockCart($cart_id);
            if (false === $locked) {
                DigitealLogger::logWarning('[webhook] Another notification for cart '.$cart_id.' is still being processed');

                return 'Another notification for this cart is being processed';
            }
            if (null === $locked) {
                DigitealLogger::logWarning('[webhook] No database lock available, cart '.$cart_id.' processed without it');
            }

            try {
                $order_id = DigitealTools::getOrderIdByCartId($cart_id);
                if ($order_id !== false && $order_id > 0) { // Order already exists
                    DigitealLogger::logInfo('[webhook] Order '.$order_id.' already exist with cart '.$cart_id);

                    $order = new Order((int) $order_id);
                    $old_state = (int) $order->getCurrentState();
                    DigitealLogger::logInfo('[webhook] Current state for order '.$order_id.' (cart '.$cart_id.') is : '.$old_state);
                    self::noteAdditionalPayment($order, $payload);

                    return 'Order already exists';
                }

                DigitealLogger::logInfo('[webhook] Create order for cart id '.$cart->id);

                // Retrieve customer from cart.
                $customer = new Customer((int) $cart->id_customer);

                // Retrieve currency used
                $currency = $payload['paymentRequestInformation']['currency'];
                $currency_id = is_string($currency) ? (int) Currency::getIdByIsoCode($currency) : 0;
                if (!$currency_id) {
                    DigitealLogger::logError('[webhook] Unknown currency '.var_export($currency, true).' for cart '.$cart_id);

                    return 'Unknown currency';
                }

                if ($currency_id !== (int) $cart->id_currency) {
                    DigitealLogger::logError('[webhook] Notified currency '.$currency.' differs from the currency of cart '.$cart_id);

                    return 'Notified currency does not match the cart currency';
                }

                $notified_cents = self::parseAmountInCents(DigitealTools::findInArray('amountInCents', $payload['paymentRequestInformation']));
                if (false === $notified_cents) {
                    DigitealLogger::logError('[webhook] Invalid notified amount for cart '.$cart_id);

                    return 'Invalid notified amount';
                }

                $cart_total = (float) $cart->getOrderTotal();
                $cart_cents = (int) round($cart_total * 100);

                if (abs($cart_cents - $notified_cents) > 1) {
                    DigitealLogger::logError('[webhook] Notified amount of '.$notified_cents.' cents does not match the total of cart '.$cart_id.', '.$cart_cents.' cents');

                    return 'Notified amount does not match the cart total';
                }

                $total_paid = $cart_total;

                DigitealLogger::logInfo('[webhook] Notified amount '.$notified_cents.' cents, cart total '.$cart_cents.' cents');

                // Set the title of the order transaction that will displayed in the backoffice
                $title = self::sanitizePaymentMethod($payload['paymentMethod']).' [Digiteal]';
                $transaction_id = self::sanitizeTransactionId($payload['bankTransactionID']);

                // Add transaction_id to the extra data to retrieve the information in the backoffice
                $extra_vars = [];
                $extra_vars['transaction_id'] = $transaction_id;

                $execution_date = DigitealTools::findInArray('executionTimestamp', $payload);
                $message = json_encode([
                    'transaction_id'  => $transaction_id,
                    'payment_id'      => self::sanitizeTransactionId(DigitealTools::findInArray('paymentID', $payload['paymentRequestInformation'])),
                    'payment_method'  => self::sanitizePaymentMethod($payload['paymentMethod']),
                    'amount_in_cents' => $notified_cents,
                    'currency'        => $currency,
                    'execution_date'  => is_scalar($execution_date) ? substr((string) $execution_date, 0, 64) : '',
                ]);

                // Set the status for payment accepted
                $state = Configuration::get('PS_OS_PAYMENT');

                $digiteal = new Digiteal();
                // Call payment module validateOrder.
                $digiteal->validateOrder(
                    $cart->id,
                    $state,
                    $total_paid,
                    $title,
                    $message,
                    $extra_vars,
                    $currency_id,
                    true,
                    $customer->secure_key
                );
                DigitealLogger::logInfo('[webhook] Digiteal->validateOrder called for cart id '.$cart->id);

                return 'Order created';
            } finally {
                if (true === $locked) {
                    DigitealTools::unlockCart($cart_id);
                }
            }
        }

        /**
         * Leave a private note on the order when Digiteal reports a payment it does not record.
         *
         * The pay button accepts several payments of the same request : a buyer who pays twice
         * still gets one order, and the second payment would go unnoticed. Only a notification
         * for the amount and currency of the order, with a transaction id the order does not
         * know yet, leaves a note, once.
         *
         * @param OrderCore $order
         * @param array     $payload
         */
        private static function noteAdditionalPayment($order, $payload)
        {
            $transaction_id = self::sanitizeTransactionId(DigitealTools::findInArray('bankTransactionID', $payload));
            $cents = self::parseAmountInCents(DigitealTools::findInArray('amountInCents', $payload['paymentRequestInformation']));
            $currency = DigitealTools::findInArray('currency', $payload['paymentRequestInformation']);
            if ('' === $transaction_id || false === $cents || !is_string($currency)
                || abs($cents - (int) round((float) $order->total_paid * 100)) > 1
                || (int) Currency::getIdByIsoCode($currency) !== (int) $order->id_currency) {
                return;
            }

            foreach ($order->getOrderPayments() as $payment) {
                if ((string) $payment->transaction_id === $transaction_id) {
                    return;
                }
            }

            foreach (Message::getMessagesByOrderId((int) $order->id, true) as $existing) {
                if (isset($existing['message']) && false !== strpos($existing['message'], $transaction_id)) {
                    return;
                }
            }

            DigitealLogger::logError('[webhook] Order '.(int) $order->id.' : Digiteal reported another payment, transaction '.$transaction_id);

            $module = Module::getInstanceByName('digiteal');
            $message = new Message();
            $message->id_order = (int) $order->id;
            $message->id_cart = (int) $order->id_cart;
            $message->id_customer = (int) $order->id_customer;
            $message->private = 1;
            $message->message = sprintf(
                $module->l('Digiteal reported another payment for this cart (transaction %s). Check it in your Digiteal account and refund it if it is a duplicate.'),
                $transaction_id
            );
            $message->add();
        }

        /**
         * Amount notified by Digiteal, in cents.
         *
         * The API documents amountInCents as a 64 bit integer. A missing, negative, fractional or
         * out of range value is refused instead of being cast : a cast would turn it into an
         * arbitrary amount, and PHP 8.5 warns when a float does not fit in an integer.
         *
         * @param mixed $amount
         *
         * @return int|false
         */
        private static function parseAmountInCents($amount)
        {
            if (is_int($amount)) {
                return $amount >= 0 ? $amount : false;
            }

            if (is_string($amount) && preg_match('/^[0-9]{1,15}$/', $amount)) {
                return (int) $amount;
            }

            if (is_float($amount) && $amount >= 0 && $amount < 1e15 && floor($amount) == $amount) {
                return (int) $amount;
            }

            return false;
        }

        /**
         * Compact form of a VAT number, as both the payload and the configuration may carry it.
         *
         * A notification names the company it was issued for (requestorVAT) : Digiteal can
         * route the notifications of several companies, or of several shops, to the same URL,
         * and "cart-<id>" alone then designates another merchant's cart.
         *
         * @param mixed $vatNumber
         *
         * @return string
         */
        private static function normalizeVatNumber($vatNumber)
        {
            return is_scalar($vatNumber) ? strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $vatNumber)) : '';
        }

        /**
         * Payment method name shown as the payment label of the order.
         *
         * Digiteal sends more names than the module offers at checkout (SCT for instance), so
         * the value is filtered by charset rather than against a list : it ends up in back
         * office pages that do not all escape their output.
         *
         * @param mixed $paymentMethod
         *
         * @return string
         */
        private static function sanitizePaymentMethod($paymentMethod)
        {
            $method = is_string($paymentMethod) ? strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $paymentMethod)) : '';

            return '' === $method ? 'DIGITEAL' : substr($method, 0, 32);
        }

        /**
         * Bank transaction id stored on the order payment, limited to the size of its column.
         *
         * @param mixed $transactionId
         *
         * @return string
         */
        private static function sanitizeTransactionId($transactionId)
        {
            if (!is_scalar($transactionId)) {
                return '';
            }

            return substr(preg_replace('#[^A-Za-z0-9._:/+=-]#', '', (string) $transactionId), 0, 254);
        }

        /**
         * Handle a PAYMENT_INITIATION_ERROR notification.
         *
         * @param bool $initController Build a FrontController while rebuilding the context. Must be
         *                             false when already running inside a front controller.
         *
         * @throws PrestaShopDatabaseException
         * @throws PrestaShopException
         *
         * @return string Human readable outcome, meant for the (hidden) response body
         */
        public static function handlePaymentInitiationError($initController = true)
        {
            DigitealLogger::logError('[webhook] [Payment initiation error]');

            $payload = self::readPayload();
            if (null === $payload) {
                return 'Invalid body';
            }

            if (!DigitealTools::checkWebhookPaymentInitiationError($payload)) {
                DigitealLogger::logError('[webhook] Check data from payment initiation error failed : '.self::describe($payload));

                return 'Check data from payment initiation error failed';
            }

            $cart_id = self::getCartId($payload);
            if (false === $cart_id) {
                DigitealLogger::logError('[webhook] Cannot retrieve cart id from remittance info : '.self::describe($payload));

                return 'Cannot retrieve cart id from remittance info';
            }

            $cart = new Cart($cart_id);
            if (!Validate::isLoadedObject($cart)) {
                DigitealLogger::logError('[webhook] Cart '.$cart_id.' not loaded properly');

                return 'Cart not loaded properly';
            }

            try {
                DigitealTools::buildPrestashopContext($cart, $initController);
            } catch (Exception $e) {
                DigitealLogger::logError('[webhook] Exception to build Prestashop context : '.$e->getMessage());

                return 'Exception to build Prestashop context: '.$e->getMessage();
            }

            return 'Payment initiation error handled';
        }
    }
}
