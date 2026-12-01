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

if (!class_exists('DigitealCompanyStatus', false)) {
    class DigitealCompanyStatus extends DigitealConfiguration
    {
        /**
         * @var string
         */
        private $mode;

        /**
         * @var string
         */
        private $kpiid;

        /**
         * @var string
         */
        private $kpiidt;

        /**
         * @var string
         */
        private $integratorId;

        /**
         * @var string
         */
        private $ibans;

        /**
         * @var string
         */
        private $selectedIban;

        /**
         * @var string
         */
        private $selectedPaymentMethods;

        /**
         * Identification number of the company.
         *
         * @var string
         */
        private $identificationNumber;

        /**
         * VAT number of the company.
         *
         * @var string
         */
        private $vatNumber;

        /**
         * @var string
         */
        private $companyName;

        /**
         * @var string
         */
        private $status;

        /**
         * @var string
         */
        private $canSendFunds;

        /**
         * @var string
         */
        private $canReceiveFunds;

        /**
         * @var string
         */
        private $contactPersonEmail;

        /**
         * @var string
         */
        private $paymentMethods;

        /**
         * @var string
         */
        private $companyRegistrationLink;

        /**
         * @var string
         */
        private $webhookValidationUrl;

        /**
         * @var string
         */
        private $webhookErrorUrl;

        /**
         * @var string
         */
        private $moduleReady = false;

        /**
         * @return string
         */
        public function getKpiid()
        {
            return 1 === (int) $this->mode ? $this->kpiidt : $this->kpiid;
        }

        /**
         * @return string
         */
        public function getMode()
        {
            return $this->mode;
        }

        /**
         * @param string $mode
         */
        public function setMode($mode)
        {
            $this->mode = $mode;
        }

        /**
         * @return string
         */
        public function getIdentificationNumber()
        {
            return $this->identificationNumber;
        }

        /**
         * @param string $identificationNumber
         */
        public function setIdentificationNumber($identificationNumber)
        {
            $this->identificationNumber = $identificationNumber;
        }

        /**
         * @return string
         */
        public function getVatNumber()
        {
            return $this->vatNumber;
        }

        /**
         * @param string $vatNumber
         */
        public function setVatNumber($vatNumber)
        {
            $this->vatNumber = $vatNumber;
        }

        /**
         * @return string
         */
        public function getCompanyName()
        {
            return $this->companyName;
        }

        /**
         * @param string $companyName
         */
        public function setCompanyName($companyName)
        {
            $this->companyName = $companyName;
        }

        /**
         * @return string
         */
        public function getStatus()
        {
            return $this->status;
        }

        /**
         * @param string $status
         */
        public function setStatus($status)
        {
            $this->status = $status;
        }

        /**
         * @return string
         */
        public function getCanSendFunds()
        {
            return $this->canSendFunds;
        }

        /**
         * @param string $canSendFunds
         */
        public function setCanSendFunds($canSendFunds)
        {
            $this->canSendFunds = $canSendFunds;
        }

        /**
         * @return string
         */
        public function getCanReceiveFunds()
        {
            return $this->canReceiveFunds;
        }

        /**
         * @return string
         */
        public function getContactPersonEmail()
        {
            return $this->contactPersonEmail;
        }

        /**
         * @param string $contactPersonEmail
         */
        public function setContactPersonEmail($contactPersonEmail)
        {
            $this->contactPersonEmail = $contactPersonEmail;
        }

        /**
         * @return string
         */
        public function getPaymentMethods()
        {
            return $this->paymentMethods;
        }

        /**
         * @param string $paymentMethods
         */
        public function setPaymentMethods($paymentMethods)
        {
            $this->paymentMethods = $paymentMethods;
        }

        /**
         * @return string
         */
        public function getCompanyRegistrationLink()
        {
            return DigitealRest::getEndPoint().$this->companyRegistrationLink;
        }

        /**
         * @param string $companyRegistrationLink
         */
        public function setCompanyRegistrationLink($companyRegistrationLink)
        {
            $this->companyRegistrationLink = $companyRegistrationLink;
        }

        /**
         * @return string
         */
        public function getWebhookValidationUrl()
        {
            return $this->webhookValidationUrl;
        }

        /**
         * @param string $webhookValidationUrl
         */
        public function setWebhookValidationUrl($webhookValidationUrl)
        {
            $this->webhookValidationUrl = $webhookValidationUrl;
        }

        /**
         * @return string
         */
        public function getWebhookErrorUrl()
        {
            return $this->webhookErrorUrl;
        }

        /**
         * @return string
         */
        public function getModuleReady()
        {
            return $this->moduleReady;
        }

        /**
         * @param string $moduleReady
         */
        public function setModuleReady($moduleReady)
        {
            $this->moduleReady = $moduleReady;
        }

        /**
         * @param string $webhookErrorUrl
         */
        public function setWebhookErrorUrl($webhookErrorUrl)
        {
            $this->webhookErrorUrl = $webhookErrorUrl;
        }

        /**
         * @return string
         */
        public function getIntegratorId()
        {
            return $this->integratorId;
        }

        /**
         * @param string $integratorId
         */
        public function setIntegratorId($integratorId)
        {
            $this->integratorId = $integratorId;
        }

        /**
         * @return string
         */
        public function getIbans()
        {
            return $this->ibans;
        }

        /**
         * @param string $ibans
         */
        public function setIbans($ibans)
        {
            $this->ibans = $ibans;
        }

        /**
         * @return string
         */
        public function getSelectedIban()
        {
            return $this->selectedIban;
        }

        /**
         * @param string $selectedIban
         */
        public function setSelectedIban($selectedIban)
        {
            $this->selectedIban = $selectedIban;
        }

        /**
         * @return string
         */
        public function getSelectedPaymentMethods()
        {
            return $this->selectedPaymentMethods;
        }

        /**
         * @param string $selectedPaymentMethods
         */
        public function setSelectedPaymentMethods($selectedPaymentMethods)
        {
            $this->selectedPaymentMethods = $selectedPaymentMethods;
        }

        /**
         * DigitealCompanyStatus constructor.
         */
        public function __construct()
        {
            $this->load();
        }

        /**
         * Load data from database.
         */
        protected function load()
        {
            $properties = get_object_vars($this);
            foreach ($properties as $k => $v) {
                $key = (string) $k;
                $this->$key = $this->get($k);
            }
        }

        /**
         * Erase all values and reload.
         */
        public function emptyAndReload()
        {
            $properties = get_object_vars($this);
            foreach ($properties as $k => $v) {
                $key = (string) $k;
                if (!in_array($key, ['mode', 'kpiid', 'kpiidt'])) {
                    $this->updateValue($key, null);
                }
            }
            $this->load();
        }

        /**
         * Save.
         */
        public function save()
        {
            $properties = get_object_vars($this);
            foreach ($properties as $k => $v) {
                $key = (string) $k;
                $this->updateValue($key, (string) $v);
            }
            $this->updateValue('paymentMethods', $this->paymentMethods);
        }

        /*
            public function isStatusReady()
            {
                if ($this->status === 'PROD') {
                    return true;
                }
                return false;
            }
        */

        /**
         * @return bool
         */
        public function canReceiveFunds()
        {
            if ($this->canReceiveFunds) {
                return true;
            }

            return false;
        }

        /**
         * @return bool
         */
        public function isCompanyFound()
        {
            if ($this->status === 'PROD') {
                return true;
            }

            return false;
        }

        /**
         * @return bool
         */
        public function hasVatNumber()
        {
            if (!empty($this->vatNumber)) {
                return true;
            }

            return false;
        }

        /**
         * @return bool
         */
        public function hasCompanyRegistrationLink()
        {
            if (!empty($this->companyRegistrationLink)) {
                return true;
            }

            return false;
        }

        /**
         * @return bool
         */
        public function hasSelectedIban()
        {
            if (!empty($this->selectedIban)) {
                return true;
            }

            return false;
        }

        /**
         * @return array
         */
        public function getPaymentMethodsAsArray()
        {
            if (empty($this->paymentMethods)) {
                return [];
            }

            $methods = json_decode($this->paymentMethods, true);
            if (!is_array($methods)) {
                return [];
            }

            return array_values(DigitealPaymentMethod::cleanPaymentMethods(
                array_map('strtoupper', array_filter($methods, 'is_string'))
            ));
        }

        /**
         * @return string|null
         */
        public function getPaymentMethodsLogos()
        {
            $payment_methods = $this->getPaymentMethodsAsArray();
            if (count($payment_methods) === 0) {
                return null;
            }

            return strtolower(implode('-', $payment_methods));
        }

        /**
         * @return array
         */
        public function getIbansAsArray()
        {
            if (empty($this->ibans)) {
                return [];
            }

            $ibans = json_decode($this->ibans, true);

            return is_array($ibans) ? array_values(array_filter($ibans, 'is_string')) : [];
        }

        /**
         * @throws \Exception
         *
         * @return bool
         */
        public function checkRestStatus()
        {
            if (empty($this->vatNumber)) {
                return false;
            }

            $client = new DigitealRest();
            $requestData = ['vatNumber' => $this->vatNumber];

            if (false !== ($response = $client->get('/api/v1/integrator/company-info', $requestData))) {
                if (is_array($response)) {
                    $errorCode = DigitealTools::findInArray('errorCode', $response);
                    if (isset($errorCode)) {
                        $errorMessage = DigitealTools::findInArray('errorMessage', $response);
                        $errorSubjects = DigitealTools::findInArray('errorSubjects', $response);
                        $requestId = DigitealTools::findInArray('requestId', $response);
                    } else {
                        $this->status = DigitealTools::findInArray('status', $response);
                        $this->canReceiveFunds = DigitealTools::findInArray('canReceiveFunds', $response);
                        $this->canSendFunds = DigitealTools::findInArray('canSendFunds', $response);
                        if ($this->status === 'PROD') {
                            $this->companyName = DigitealTools::findInArray('companyName', $response);
                            $this->identificationNumber = DigitealTools::findInArray('id', $response);
                            $this->integratorId = DigitealTools::findInArray('integratorId', $response);

                            $ibans = DigitealTools::findInArray('ibans', $response, []);
                            $ibans = is_array($ibans) ? array_values(array_filter($ibans, 'is_string')) : [];
                            if (count($ibans) === 1) {
                                $this->selectedIban = $ibans[0];
                            } else {
                                $this->selectedIban = null;
                            }
                            $this->ibans = json_encode($ibans);
                            $paymentMethods = DigitealTools::findInArray('paymentMethods', $response, []);
                            $paymentMethods = DigitealPaymentMethod::cleanPaymentMethods($paymentMethods);
                            $this->paymentMethods = strtoupper(json_encode($paymentMethods));
                            $this->save();

                            return true;
                        } else {
                            $this->save();

                            return true;
                        }
                    }
                }
            }

            return false;
        }

        /**
         * @return string
         */
        public function generateCompanyRegistrationLink()
        {
            $email = str_replace(['%40', '%2B'], ['@', '+'], rawurlencode((string) $this->contactPersonEmail));
            $url = '/#/register/'.$email
                .'/?vatNumber='.rawurlencode((string) $this->vatNumber)
                .'&companyName='.rawurlencode((string) $this->companyName)
                .'&paymentMethods='.rawurlencode((string) $this->paymentMethods)
                .'&integratorID='.(int) $this->getKpiid()
                .'&forBusiness=true&pack=START';
            $this->updateValue('companyRegistrationLink', $url);
            $this->load();

            return $url;
        }

        /**
         * Call API to configure PAYMENT_INITIATED and PAYMENT_INITIATION_ERROR webhook.
         *
         * Digiteal attaches the webhooks to the company of the account used to call it, whatever
         * VAT number the module is configured with. A Digiteal account of another company would
         * receive the notifications of this shop while the payments are made to the configured
         * one, so that no order is ever recorded. The company of the account is therefore read
         * first and nothing is written when Digiteal reports another VAT number. A company that
         * has no webhook configuration yet may not report it : it is then read again once the
         * webhooks are registered, before anything else is pushed or stored.
         *
         * The credentials authenticating the notifications are only pushed when both URLs use
         * HTTPS : the webhooks are registered either way, so that a shop without SSL keeps
         * receiving its orders.
         *
         * @param string      $validationUrl
         * @param string      $errorUrl
         * @param string      $username
         * @param string      $password
         * @param string|null $otherCompanyVat Set to the VAT number Digiteal reports for the account when it is not the configured one
         *
         * @throws \Exception
         *
         * @return bool
         */
        public function generateWebhookConfiguration($validationUrl, $errorUrl, $username, $password, &$otherCompanyVat = null)
        {
            $otherCompanyVat = null;
            if (empty($username) && empty($password)) {
                return false;
            }

            $account = $this->restGetWebhookConfiguration($username, $password);
            if (in_array($account['status'], [401, 403], true)) {
                DigitealLogger::logError('[webhook] Digiteal refused the account entered to configure the webhooks');

                return false;
            }

            $accountVat = self::getConfigurationVatNumber($account['config']);
            if ($this->isOtherCompanyVat($accountVat)) {
                $otherCompanyVat = $accountVat;
                DigitealLogger::logError('[webhook] The Digiteal account entered belongs to the company '.$accountVat.', not to '.$this->vatNumber.' : nothing registered');

                return false;
            }

            if (!$this->restGenerateWebhook('PAYMENT_INITIATED', $validationUrl, $username, $password)) {
                return false;
            }

            if (!$this->restGenerateWebhook('PAYMENT_INITIATION_ERROR', $errorUrl, $username, $password)) {
                return false;
            }

            if ('' === $accountVat) {
                $registered = $this->restGetWebhookConfiguration($username, $password);
                $accountVat = self::getConfigurationVatNumber($registered['config']);
                if ($this->isOtherCompanyVat($accountVat)) {
                    $otherCompanyVat = $accountVat;
                    DigitealLogger::logError('[webhook] The webhooks have been registered for the company '.$accountVat.' instead of '.$this->vatNumber.' : the Digiteal account entered belongs to another company');

                    return false;
                }
            }

            if ($this->contactPersonEmail !== $username) {
                $this->contactPersonEmail = $username;
                $this->updateValue('contactPersonEmail', $username);
            }

            if (DigitealWebhookAuth::isSecureUrl($validationUrl) && DigitealWebhookAuth::isSecureUrl($errorUrl)) {
                $this->pushWebhookCredentials($username, $password);
            } else {
                DigitealLogger::logWarning('[webhook] Notification URLs not served over HTTPS : the credentials are not sent to Digiteal, which would transmit them in clear');
            }

            return true;
        }

        /**
         * Ask Digiteal to authenticate the calls it makes to the webhooks of this shop.
         *
         * A failure here is not fatal : the webhooks are registered and keep working, they just
         * stay unauthenticated, which the configuration page then reports to the merchant.
         *
         * @param $username
         * @param $password
         *
         * @throws \Exception
         *
         * @return bool
         */
        public function pushWebhookCredentials($username, $password)
        {
            $auth = new DigitealWebhookAuth();
            $credentials = $auth->generateCredentials();
            if (false === $credentials) {
                return false;
            }

            if (!$this->restSetWebhookCredentials($credentials[0], $credentials[1], $username, $password)) {
                DigitealLogger::logError('[webhook] Digiteal refused the webhook credentials : the notifications of this shop stay unauthenticated');

                return false;
            }

            $registered = $this->restGetWebhookLogin($username, $password);
            if ($registered !== $credentials[0]) {
                DigitealLogger::logError('[webhook] Digiteal accepted the webhook credentials but does not report them back : notifications stay accepted without authentication, push the credentials again from the configuration page');

                return false;
            }

            $auth->setConfirmed(true);

            return true;
        }

        /**
         * Login Digiteal reports for the webhook configuration of the company.
         *
         * Read back after pushing the credentials, so that the module never starts refusing
         * notifications on a pair Digiteal did not actually record : such a notification would be
         * refused again at each hourly retry Digiteal makes, which would mean a lost order.
         *
         * @param $username
         * @param $password
         *
         * @return string|false
         */
        private function restGetWebhookLogin($username, $password)
        {
            $result = $this->restGetWebhookConfiguration($username, $password);
            if (is_array($result['config']) && isset($result['config']['login']) && is_string($result['config']['login'])) {
                return $result['config']['login'];
            }

            return false;
        }

        /**
         * Webhook configuration of the company a Digiteal account belongs to.
         *
         * GET /api/v1/webhook answers for the company of the account used to call it ; its
         * documentation states that the answer carries the vatNumber and the identificationNumber
         * of that company.
         *
         * @param string $username
         * @param string $password
         *
         * @return array HTTP status under "status", decoded configuration or null under "config"
         */
        private function restGetWebhookConfiguration($username, $password)
        {
            $client = new DigitealRest();
            $response = $client->get('/api/v1/webhook', [], $username.':'.$password);

            return [
                'status' => $client->getLastHttpCode(),
                'config' => is_array($response) && !isset($response['errorCode']) ? $response : null,
            ];
        }

        /**
         * VAT number of the company a webhook configuration belongs to, as Digiteal reports it.
         *
         * Read from vatNumber, or from an identificationNumber of the VAT scheme such as
         * "FR:VAT:FR09818312563".
         *
         * @param mixed $config
         *
         * @return string Empty when Digiteal does not tell
         */
        private static function getConfigurationVatNumber($config)
        {
            if (!is_array($config)) {
                return '';
            }

            if (isset($config['vatNumber']) && is_string($config['vatNumber'])) {
                $vatNumber = self::normalizeVatNumber($config['vatNumber']);
                if ('' !== $vatNumber) {
                    return $vatNumber;
                }
            }

            if (isset($config['identificationNumber']) && is_string($config['identificationNumber'])
                && 1 === preg_match('/^[A-Z]{2}:VAT:(.+)$/i', $config['identificationNumber'], $matches)) {
                return self::normalizeVatNumber($matches[1]);
            }

            return '';
        }

        /**
         * Is this VAT number, reported by Digiteal, the one of another company than the configured one ?
         *
         * Only a VAT number Digiteal actually reported can block the configuration : an empty
         * one means Digiteal did not tell, which must not prevent a merchant from configuring.
         *
         * @param string $vatNumber
         *
         * @return bool
         */
        private function isOtherCompanyVat($vatNumber)
        {
            $configured = self::normalizeVatNumber($this->vatNumber);
            $reported = self::normalizeVatNumber($vatNumber);
            if ('' === $configured || '' === $reported || $configured === $reported) {
                return false;
            }

            return preg_replace('/^[A-Z]{2}/', '', $configured) !== preg_replace('/^[A-Z]{2}/', '', $reported);
        }

        /**
         * Uppercase VAT number without spaces, dots or dashes.
         *
         * The country prefix is optional in what the merchant enters, Digiteal always returns it :
         * isOtherCompanyVat() compares the numbers with and without it.
         *
         * @param mixed $vatNumber
         *
         * @return string
         */
        private static function normalizeVatNumber($vatNumber)
        {
            return is_string($vatNumber) ? preg_replace('/[^A-Z0-9]/', '', strtoupper($vatNumber)) : '';
        }

        /**
         * Call API to set the credentials Digiteal uses to call the webhooks.
         *
         * Only the credentials are sent : PUT /api/v1/webhook/configuration overrides them alone,
         * where POST on the same route would drop every webhook already configured for the
         * company, including those of other Digiteal integrations.
         *
         * @param $login
         * @param $secret
         * @param $username
         * @param $password
         *
         * @throws \Exception
         *
         * @return bool
         */
        private function restSetWebhookCredentials($login, $secret, $username, $password)
        {
            $client = new DigitealRest();

            $requestData = [
                'login'    => $login,
                'password' => $secret,
            ];
            $authData = $username.':'.$password;
            if (false !== ($response = $client->put('/api/v1/webhook/configuration', $requestData, $authData))) {
                if (is_array($response)) {
                    $errorCode = DigitealTools::findInArray('errorCode', $response);
                    if (isset($errorCode)) {
                        DigitealLogger::logError('[webhook] Setting the webhook credentials failed : '.var_export($response, true));

                        return false;
                    }

                    $success = DigitealTools::findInArray('success', $response);
                    if (isset($success) && $success == true) {
                        return true;
                    }
                }
            }

            return false;
        }

        /**
         * Call API to configure a webhook.
         *
         * @param $type
         * @param $url
         * @param $username
         * @param $password
         *
         * @throws \Exception
         *
         * @return bool
         */
        private function restGenerateWebhook($type, $url, $username, $password)
        {
            $client = new DigitealRest();

            $requestData = [
                'type' => $type,
                'url'  => $url,
            ];
            $authData = $username.':'.$password;
            if (false !== ($response = $client->post('/api/v1/webhook', $requestData, $authData))) {
                if (is_array($response)) {
                    $errorCode = DigitealTools::findInArray('errorCode', $response);
                    if (isset($errorCode)) {
                        $errorMessage = DigitealTools::findInArray('errorMessage', $response);
                        $errorSubjects = DigitealTools::findInArray('errorSubjects', $response);
                        $requestId = DigitealTools::findInArray('requestId', $response);

                        return false;
                    } else {
                        $success = DigitealTools::findInArray('success', $response);
                        if (isset($success) && $success == true) {
                            return true;
                        }
                    }
                }
            }

            return false;
        }
    }
}
