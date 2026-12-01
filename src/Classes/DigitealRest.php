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

if (!class_exists('DigitealRest', false)) {
    class DigitealRest
    {
        /**
         * Kixell integrator id on the production platform of Digiteal.
         */
        const INTEGRATOR_ID_PROD = 19848369;

        /**
         * Kixell integrator id on the test platform of Digiteal.
         */
        const INTEGRATOR_ID_TEST = 27301;

        /**
         * @var int
         */
        private $connectionTimeout = 45;

        /**
         * @var int
         */
        private $timeout = 45;

        /**
         * HTTP status of the last call, 0 when no answer was received.
         *
         * @var int
         */
        private $lastHttpCode = 0;

        /**
         * HTTP status of the last call made with this client.
         *
         * Lets a caller tell credentials Digiteal refused (401, 403) from a resource it does not
         * have (404), which the decoded body alone does not always say.
         *
         * @return int
         */
        public function getLastHttpCode()
        {
            return $this->lastHttpCode;
        }

        /**
         * @return string
         */
        public static function getEndPoint($mode = null)
        {
            if (Configuration::get('KD_MODE') || $mode) {
                return 'https://test.digiteal.eu';
            } else {
                return 'https://api.digiteal.eu';
            }
        }

        /**
         * @param      $target
         * @param      $data
         * @param null $auth
         *
         * @return array|false|mixed|null
         */
        public function post($target, $data, $auth = null)
        {
            try {
                return $this->callCurl($target, json_encode($data), $auth);
            } catch (Exception $e) {
                DigitealLogger::logError('[Exception] DigitealRest:post : '.$e->getMessage());
            }

            return false;
        }

        /**
         * @param      $target
         * @param      $data
         * @param null $auth
         *
         * @return array|false|mixed|null
         */
        public function put($target, $data, $auth = null)
        {
            try {
                return $this->callCurl($target, json_encode($data), $auth, 'PUT');
            } catch (Exception $e) {
                DigitealLogger::logError('[Exception] DigitealRest:put : '.$e->getMessage());
            }

            return false;
        }

        /**
         * @param      $target
         * @param      $data
         * @param null $auth
         *
         * @return array|false|mixed|null
         */
        public function get($target, $data, $auth = null)
        {
            try {
                $query = is_array($data) && count($data) > 0 ? '?'.http_build_query($data) : '';

                return $this->callCurl($target.$query, null, $auth);
            } catch (Exception $e) {
                DigitealLogger::logError('[Exception] DigitealRest:get : '.$e->getMessage());
            }

            return false;
        }

        /**
         * Integrator id of Kixell, written in the configuration at install time.
         *
         * @param bool|null $mode True for the test platform, otherwise the mode configured
         *
         * @return int
         */
        public static function getConf($mode = null)
        {
            if (Configuration::get('KD_MODE') || $mode) {
                return self::INTEGRATOR_ID_TEST;
            }

            return self::INTEGRATOR_ID_PROD;
        }

        /**
         * @param        $target
         * @param null   $data
         * @param null   $auth
         * @param string $method Overrides the HTTP verb cURL would pick from $data
         *
         * @throws Exception
         *
         * @return array|mixed|null
         */
        private function callCurl($target, $data = null, $auth = null, $method = null)
        {
            $url = self::getEndPoint().$target;
            $this->lastHttpCode = 0;

            $headers = [
                'Content-type: application/json',
            ];

            if (!empty($auth)) {
                array_push($headers, 'Authorization: Basic '.base64_encode($auth));
            }

            $curl = curl_init($url);
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 7.0; SM-G892A Build/NRD90M; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/60.0.3112.107 Mobile Safari/537.36',
                CURLOPT_HTTPAUTH       => CURLAUTH_BASIC,
                CURLOPT_HEADER         => false,
                CURLOPT_CONNECTTIMEOUT => $this->connectionTimeout,
                CURLOPT_TIMEOUT        => $this->timeout,
            ];
            if (!is_null($data)) {
                $options[CURLOPT_POST] = true;
                $options[CURLOPT_POSTFIELDS] = $data;
            }
            if (!is_null($method)) {
                $options[CURLOPT_CUSTOMREQUEST] = $method;
            }
            curl_setopt_array($curl, $options);

            $raw_response = curl_exec($curl);
            $info = curl_getinfo($curl);

            $http_code = $info['http_code'];
            $this->lastHttpCode = (int) $http_code;
            if (!in_array($http_code, [200, 401, 403, 404, 500])) {
                $error = curl_error($curl);
                $errno = curl_errno($curl);
                if (PHP_VERSION_ID < 80000) {
                    curl_close($curl);
                }
                $msg = "Call to URL $url failed with unexpected status: {$info['http_code']}";
                if ($raw_response) {
                    $msg .= ", raw response: $raw_response";
                }

                if ($errno) {
                    $msg .= ", cURL error: $error ($errno)";
                }

                $msg .= ', cURL info: '.print_r($info, true);

                throw new Exception($msg, -1);
            }

            $response = json_decode((string) $raw_response, true);
            if (!is_array($response)) {
                $errno = curl_errno($curl);
                $response = ['success' => empty($errno) && $http_code === 200];
            }
            if (PHP_VERSION_ID < 80000) {
                curl_close($curl);
            }

            return $response;
        }
    }
}
