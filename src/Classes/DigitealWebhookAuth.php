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
     * itself and pushes it to Digiteal when the merchant enters their Digiteal credentials.
     *
     * The pair goes through three states :
     *  - none : no pair pushed, as on shops configured before this mechanism existed ;
     *  - confirmed : Digiteal accepted the pair and reports it back ;
     *  - active : a notification carrying the pair has arrived.
     * Notifications are refused only once the pair is active. A pair Digiteal recorded is not
     * a pair Digiteal uses : the notifications of a company may come from another webhook
     * configuration, registered long ago or by its integrator, which carries no credentials.
     * Refusing them before Digiteal has proven that it sends the pair would lose orders, the
     * documentation not promising that a refused notification is sent again.
     *
     * Only an authenticated notification ever writes, to activate the pair : an anonymous one
     * can neither alter the configuration nor fill the database. Every value lives in the
     * global scope, because the back office reads it there while a notification runs in the
     * context of a shop on a multistore installation.
     */
    class DigitealWebhookAuth extends DigitealConfiguration
    {
        const PASSWORD_HASH_PREFIX = 'sha256:';

        /**
         * @param string $key
         *
         * @return string|false
         */
        public function get($key)
        {
            return Configuration::getGlobalValue(self::PREFIX.strtoupper($key));
        }

        /**
         * @param string $key
         * @param mixed  $value
         *
         * @return bool
         */
        public function updateValue($key, $value)
        {
            return Configuration::updateGlobalValue(self::PREFIX.strtoupper($key), $value);
        }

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
         * Stored password : its digest, or the password itself when stored by 1.0.6.
         *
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
         * A new pair starts unconfirmed and inactive : the previous one no longer counts.
         *
         * @return array [login, password]
         */
        public function generateCredentials()
        {
            $login = self::randomHex(12);
            $password = self::randomHex(32);
            if (false === $login || false === $password) {
                DigitealLogger::logError('[webhook] No cryptographically secure source of randomness on this server : webhook credentials not generated');

                return false;
            }
            $login = 'ps-'.$login;

            $this->updateValue('webhookLogin', $login);
            $this->updateValue('webhookPassword', self::hashPassword($password));
            $this->updateValue('webhookAuthRequired', 0);
            $this->updateValue('webhookAuthActive', 0);

            return [$login, $password];
        }

        /**
         * Did Digiteal accept the pair and report it back ?
         *
         * Stored under KD_WEBHOOKAUTHREQUIRED, the name 1.0.6 gave to the flag it raised once
         * Digiteal had accepted the pair.
         *
         * @return bool
         */
        public function isConfirmed()
        {
            return $this->hasCredentials() && (bool) $this->get('webhookAuthRequired');
        }

        /**
         * @param bool $confirmed
         */
        public function setConfirmed($confirmed)
        {
            $this->updateValue('webhookAuthRequired', $confirmed ? 1 : 0);
        }

        /**
         * Are the notifications refused when they do not carry the pair ?
         *
         * @return bool
         */
        public function isRequired()
        {
            return $this->hasCredentials() && (bool) $this->get('webhookAuthActive');
        }

        /**
         * Reset everything, used when the module is reinitialized.
         *
         * deleteByName() removes every shop scope, including the KD_WEBHOOKAUTHREJECTED rows
         * the 1.0.7 pre-releases wrote on every refused notification.
         */
        public function reset()
        {
            foreach (['WEBHOOKLOGIN', 'WEBHOOKPASSWORD', 'WEBHOOKAUTHREQUIRED', 'WEBHOOKAUTHACTIVE', 'WEBHOOKAUTHREJECTED'] as $key) {
                Configuration::deleteByName(self::PREFIX.$key);
            }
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
                if (!$this->isRequired()) {
                    $this->setConfirmed(true);
                    $this->updateValue('webhookAuthActive', 1);
                    DigitealLogger::logInfo('['.$route.'] First authenticated notification : notifications without the credentials are refused from now on');
                }

                return true;
            }

            if (!$this->isRequired()) {
                DigitealLogger::logWarning('['.$route.'] Notification accepted without authentication : Digiteal does not send the credentials yet');

                return true;
            }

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

            $stored = $this->getPassword();
            if (0 === strpos($stored, self::PASSWORD_HASH_PREFIX)) {
                $passwordMatches = hash_equals($stored, self::hashPassword($given[1]));
            } else {
                $passwordMatches = hash_equals($stored, $given[1]);
            }

            return hash_equals($this->getLogin(), $given[0]) && $passwordMatches;
        }

        /**
         * Form under which the webhook password is stored.
         *
         * The module only needs the password in clear to send it to Digiteal, right after
         * generating it. A digest is enough to check the notifications, and keeps a copy of the
         * database from being enough to forge them. The password is 32 random bytes, so an
         * unsalted SHA-256 leaves nothing to brute force. Values stored in clear by 1.0.6 are
         * still accepted, until the 1.0.7 upgrade converts them.
         *
         * @param string $password
         *
         * @return string
         */
        public static function hashPassword($password)
        {
            return self::PASSWORD_HASH_PREFIX.hash('sha256', (string) $password);
        }

        /**
         * May Digiteal be asked to send the credentials to this notification URL ?
         *
         * Digiteal authenticates its notifications with HTTP Basic, whose credentials are only
         * Base64 encoded : its documentation restricts Basic Auth to HTTPS. A shop without SSL
         * gets http:// links from Link::getModuleLink(), the pair would then travel in clear.
         *
         * @param mixed $url
         *
         * @return bool
         */
        public static function isSecureUrl($url)
        {
            return is_string($url) && 0 === stripos($url, 'https://');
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
         * 401 with a WWW-Authenticate challenge is the standard answer to missing or wrong HTTP
         * Basic credentials. Digiteal does not document whether a refused notification is sent
         * again, which is why the pair is only required once Digiteal has reported it back, see
         * DigitealCompanyStatus::pushWebhookCredentials().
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
         * Hexadecimal string drawn from a cryptographically secure source of randomness.
         *
         * random_bytes() exists from PHP 7.0, and on PHP 5.6 only through a polyfill such as
         * paragonie/random_compat. Without it, OpenSSL is used only when it reports a strong
         * result. There is no weaker fallback : a guessable password would let anybody have
         * orders recorded as paid.
         *
         * @param int $bytes
         *
         * @return string|false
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
                if (is_string($raw) && strlen($raw) === $bytes && $strong) {
                    return bin2hex($raw);
                }
            }

            return false;
        }
    }
}
