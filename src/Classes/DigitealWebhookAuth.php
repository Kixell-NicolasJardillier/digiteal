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
 * @version   1.0.5
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__.'/DigitealConfiguration.php';
require_once __DIR__.'/DigitealLogger.php';

if (!class_exists('DigitealWebhookAuth', false)) {
    /**
     * HTTP Basic authentication of the incoming Digiteal notifications.
     *
     * The webhook creates the order and marks it paid out of the posted payload alone. Left
     * unauthenticated, anybody able to guess a cart id can therefore have an order recorded as
     * paid without a cent moving.
     *
     * Digiteal calls the webhooks of a company with the login and the password carried by its
     * webhook configuration (PUT /api/v1/webhook/configuration, fields "login" and "password" :
     * "Login used to call the webhooks (in the HTTP Basic Auth)"). The module draws that pair
     * itself, pushes it to Digiteal while the merchant is finalizing the configuration, keeps it
     * in the shop configuration and then requires it on every notification.
     *
     * Shops configured before this mechanism existed have no pair stored : their notifications
     * keep being accepted, so that no order is ever lost, and the configuration page asks the
     * merchant to finalize the configuration again to close the hole.
     */
    class DigitealWebhookAuth extends DigitealConfiguration
    {
        /**
         * Login Digiteal must present, empty while no pair has been pushed.
         *
         * @return string
         */
        public function getLogin()
        {
            return (string) $this->get('webhookLogin');
        }

        /**
         * @return string
         */
        public function getPassword()
        {
            return (string) $this->get('webhookPassword');
        }

        /**
         * @return bool
         */
        public function hasCredentials()
        {
            return '' !== $this->getLogin() && '' !== $this->getPassword();
        }

        /**
         * Draw and store a fresh pair, so that a leaked one never outlives a reconfiguration.
         *
         * @return array [login, password]
         */
        public function generateCredentials()
        {
            $login = 'ps-'.self::randomHex(12);
            $password = self::randomHex(32);

            $this->updateValue('webhookLogin', $login);
            $this->updateValue('webhookPassword', $password);

            return [$login, $password];
        }

        /**
         * Are the notifications rejected when they do not carry the expected pair ?
         *
         * @return bool
         */
        public function isRequired()
        {
            return $this->hasCredentials() && (bool) $this->get('webhookAuthRequired');
        }

        /**
         * @param bool $required
         */
        public function setRequired($required)
        {
            $this->updateValue('webhookAuthRequired', $required ? 1 : 0);
        }

        /**
         * Date of the last notification refused for a missing or wrong pair, for the warning
         * displayed on the configuration page. A genuine notification refused that way means
         * Digiteal is not sending the pair any more and that orders are being lost.
         *
         * @return string
         */
        public function getRejectedAt()
        {
            return (string) $this->get('webhookAuthRejected');
        }

        public function clearRejected()
        {
            $this->updateValue('webhookAuthRejected', '');
        }

        /**
         * Reset everything, used when the module is reinitialized.
         */
        public function reset()
        {
            $this->updateValue('webhookLogin', '');
            $this->updateValue('webhookPassword', '');
            $this->updateValue('webhookAuthRequired', 0);
            $this->updateValue('webhookAuthRejected', '');
        }

        /**
         * May the current notification be handled ?
         *
         * @param string $route Name of the entry point, for the logs
         *
         * @return bool False when the caller must answer 401 and handle nothing
         */
        public function guard($route)
        {
            if ($this->check()) {
                if (!$this->isRequired() && $this->hasCredentials()) {
                    $this->setRequired(true);
                }
                $this->clearRejected();

                return true;
            }

            if (!$this->isRequired()) {
                DigitealLogger::logWarning('['.$route.'] Notification accepted without authentication : finalize the configuration again so that Digiteal authenticates its calls');

                return true;
            }

            $this->updateValue('webhookAuthRejected', date('Y-m-d H:i:s'));
            DigitealLogger::logError('['.$route.'] Notification refused : missing or wrong HTTP Basic credentials');

            return false;
        }

        /**
         * Does the current request carry the expected pair ?
         *
         * @return bool
         */
        public function check()
        {
            if (!$this->hasCredentials()) {
                return false;
            }

            $given = self::readRequestCredentials();
            if (false === $given) {
                return false;
            }

            return hash_equals($this->getLogin(), $given[0]) && hash_equals($this->getPassword(), $given[1]);
        }

        /**
         * Credentials carried by the current request.
         *
         * PHP_AUTH_USER is only populated by mod_php : under CGI, FastCGI and PHP-FPM the header
         * has to be read back, and mod_rewrite prefixes it with REDIRECT_ when the rewrite rules
         * of the shop forward it.
         *
         * @return array|false [login, password], or false when the request carries none
         */
        public static function readRequestCredentials()
        {
            if (isset($_SERVER['PHP_AUTH_USER']) && '' !== $_SERVER['PHP_AUTH_USER']) {
                $password = isset($_SERVER['PHP_AUTH_PW']) ? $_SERVER['PHP_AUTH_PW'] : '';

                return [(string) $_SERVER['PHP_AUTH_USER'], (string) $password];
            }

            $header = '';
            foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
                if (isset($_SERVER[$key]) && '' !== $_SERVER[$key]) {
                    $header = (string) $_SERVER[$key];
                    break;
                }
            }

            if ('' === $header && function_exists('apache_request_headers')) {
                $headers = apache_request_headers();
                if (is_array($headers)) {
                    foreach ($headers as $name => $value) {
                        if (strtolower((string) $name) === 'authorization') {
                            $header = (string) $value;
                            break;
                        }
                    }
                }
            }

            if ('' === $header || stripos($header, 'basic ') !== 0) {
                return false;
            }

            $decoded = base64_decode(substr($header, 6), true);
            if (!is_string($decoded) || strpos($decoded, ':') === false) {
                return false;
            }

            $parts = explode(':', $decoded, 2);

            return [$parts[0], $parts[1]];
        }

        /**
         * Answer an unauthenticated notification and stop there.
         *
         * 401 rather than 403 : the status is retryable, so a notification refused because the
         * pair got lost on Digiteal's side is not thrown away.
         */
        public static function sendUnauthorized()
        {
            if (function_exists('http_response_code')) {
                http_response_code(401);
            } else {
                header('HTTP/1.1 401 Unauthorized');
            }
            header('WWW-Authenticate: Basic realm="Digiteal webhook"');
            header('Content-Type: text/plain; charset=utf-8');

            exit('Unauthorized');
        }

        /**
         * Hexadecimal string drawn from the best source of randomness available.
         *
         * @param int $bytes
         *
         * @return string
         */
        private static function randomHex($bytes)
        {
            if (function_exists('random_bytes')) {
                try {
                    return bin2hex(random_bytes($bytes));
                } catch (Exception $e) {
                    DigitealLogger::logError('[webhook] random_bytes unavailable : '.$e->getMessage());
                }
            }

            if (function_exists('openssl_random_pseudo_bytes')) {
                $strong = false;
                $raw = openssl_random_pseudo_bytes($bytes, $strong);
                if (is_string($raw) && $strong) {
                    return bin2hex($raw);
                }
            }

            $hex = '';
            while (strlen($hex) < $bytes * 2) {
                $hex .= md5(uniqid((string) mt_rand(0, mt_getrandmax()), true));
            }

            return substr($hex, 0, $bytes * 2);
        }
    }
}
