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

require_once _PS_MODULE_DIR_.'/digiteal/src/includeClasses.php';

/**
 * Class Digiteal.
 */
class Digiteal extends PaymentModule
{
    const MODULE_MIN_VERSION = '1.5.0';

    /**
     * Upper bound of ps_versions_compliancy. Prestashop pads a 3 part version with '.999' and
     * then refuses the install when _PS_VERSION_ is strictly greater, so '9.0.0' used to reject
     * every 9.0.1+ and 9.1.x shop. Keep a wide bound and rely on the runtime checks instead.
     */
    const MODULE_MAX_VERSION = '9.99.99';

    const REINITIALIZE_MODULE = 'fds0frk34kv';
    const SUBMIT_STEP_1 = 'g1fds56g4s3dh1';
    const SUBMIT_STEP_2 = '4768j7d4j324jj';
    const SUBMIT_STEP_5 = 'j4f6y7k1d3r9j7';
    const SUBMIT_STEP_6 = 'j44yj36rt43s54';

    /**
     * @var DigitealCompanyStatus
     */
    private $companyStatus;

    /**
     * @var string Name of the current controller
     */
    private $currentController;

    /**
     * Digiteal module constructor.
     */
    public function __construct()
    {
        $this->name = 'digiteal';
        $this->version = '1.0.7';
        $this->tab = 'payments_gateways';
        $this->author = 'Kixell';
        $this->controllers = ['redirect', 'confirmation', 'validation', 'error', 'notify', 'notifyerror'];
        if (version_compare(_PS_VERSION_, '1.7', '<')) {
            $this->is_eu_compatible = 1;
        }
        $this->bootstrap = true;
        $this->need_instance = true;
        //$this->module_key = '';
        $this->ps_versions_compliancy = ['min' => self::MODULE_MIN_VERSION, 'max' => self::MODULE_MAX_VERSION];
        $this->currencies = true;
        if (is_callable('curl_init') === false) {
            $this->_errors[] = $this->l('To be able to use this module, please activate cURL (PHP extension).');
        }
        parent::__construct();

        $this->description = $this->l('CB, Visa, Mastercard, Ideal, Bancontact, SDD & Digiteal payment module.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module ?');
        $this->currentController = Tools::strtolower(Tools::getValue('controller'));

        $this->displayName = 'Digiteal';

        try { // Mainly used for P1.5
            $id_order = Tools::getValue('id_order');
            if (false !== $id_order) {
                $order = new Order((int) $id_order);
                if (($order->module == $this->name) && ($this->context->controller instanceof OrderConfirmationController)) {
                    $this->displayName = $order->payment;
                }
            }
        } catch (Exception $e) {
        }
    }

    /**
     * Install the module.
     *
     * @return bool
     */
    public function install()
    {
        if (version_compare(_PS_VERSION_, self::MODULE_MIN_VERSION, '<')) {
            return false;
        }

        if (version_compare(_PS_VERSION_, 1.7, '<')) {
            $installed = parent::install() &&
                $this->registerHook('header') &&
                $this->registerHook('backOfficeHeader') &&
                $this->registerHook('paymentReturn');
        } else {
            $installed = parent::install() &&
                $this->registerHook('displayHeader') &&
                $this->registerHook('displayBackOfficeHeader') &&
                $this->registerHook('paymentReturn');
        }

        if ($installed) {
            $installed = Configuration::updateValue('KD_ENABLE_LOGGER', 0) &&
                Configuration::updateValue('KD_MODE', 0) &&
                Configuration::updateValue('KD_SPLIT_PAYMENT_METHODE', true);
        }
        if ($installed) {
            (false !== ($dc = DigitealRest::getConf())) ?
                $installed = Configuration::updateValue('KD_KPIID', $dc) : $installed = false;
        }
        if ($installed) {
            (false !== ($dc = DigitealRest::getConf(true))) ?
                $installed = Configuration::updateValue('KD_KPIIDT', $dc) : $installed = false;
        }

        if ($installed) {
            if (version_compare(_PS_VERSION_, '1.7', '<')) {
                if (!$this->registerHook('payment') || !$this->registerHook('displayPaymentEU')) {
                    DigitealLogger::logError('Hook payment or displayPaymentEU could not be saved.');
                    $this->_errors[] = $this->l('One or more hooks required for the module could not be saved.');
                    $installed = false;
                }
            } else {
                if (!$this->registerHook('paymentOptions')) {
                    DigitealLogger::logError('Hook paymentOptions could not be saved.');
                    $this->_errors[] = $this->l('One or more hooks required for the module could not be saved.');
                    $installed = false;
                }
            }
        }

        if (false === $installed) {
            $this->uninstall();

            return false;
        }

        return (bool) $installed;
    }

    /**
     * Uninstall the module.
     *
     * @return bool
     */
    public function uninstall()
    {
        if (version_compare(_PS_VERSION_, '1.7', '<')) {
            $uninstalled = parent::uninstall() &&
                $this->unregisterHook('header') &&
                $this->unregisterHook('backOfficeHeader') &&
                $this->unregisterHook('paymentReturn');
        } else {
            $uninstalled = parent::uninstall() &&
                $this->unregisterHook('displayHeader') &&
                $this->unregisterHook('displayBackOfficeHeader') &&
                $this->unregisterHook('paymentReturn');
        }

        if ($uninstalled) {
            $uninstalled &= Configuration::deleteByName('KD_ENABLE_LOGGER') &&
                Configuration::deleteByName('KD_ROADMAP') &&
                Configuration::deleteByName('KD_ENABLE_ROADMAP') &&
                Configuration::deleteByName('KD_KPIID') &&
                Configuration::deleteByName('KD_KPIIDT') &&
                Configuration::deleteByName('KD_MODE') &&
                Configuration::deleteByName('KD_SPLIT_PAYMENT_METHODE');
            $uninstalled &= Db::getInstance()->execute(
                'DELETE FROM `'._DB_PREFIX_."configuration` WHERE `name` LIKE 'KD!_%' ESCAPE '!'"
            );
        }

        if ($uninstalled) {
            $uninstalled = $this->uninstallTab();
        }

        return (bool) $uninstalled;
    }

    /**
     * @return bool
     */
    private function uninstallTab()
    {
        $idTab = (int) Tab::getIdFromClassName('AdminDigitealRoadmap');
        if ($idTab) {
            $tab = new Tab($idTab);

            return $tab->delete();
        }

        return true;
    }

    /**
     * @param array $params
     */
    public function hookHeader($params)
    {
        $controller = $this->context->controller;
        if ($this->currentController === 'order' || $this->currentController === 'order-opc') {
            // If there is errors during payment and the customer is redirected to the checkout,
            // then keep the cart and display the message to the customer.
            if (isset($this->context->cookie->digitealErrors)) {
                $controller->errors = array_merge(
                    $controller->errors,
                    explode("\n", $this->context->cookie->digitealErrors)
                );
                unset($this->context->cookie->digitealErrors);
            }
        }
        if (version_compare(_PS_VERSION_, '8.0.0', '>=') && method_exists($controller, 'registerJavascript') && !Configuration::get('PS_JS_THEME_CACHE')) {
            $controller->registerJavascript(
                'modules-digiteal-front',
                'modules/'.$this->name.'/views/js/front.js',
                ['position' => 'bottom', 'priority' => 80, 'version' => $this->getAssetVersion('views/js/front.js')]
            );
        } else {
            $controller->addJS($this->_path.'views/js/front.js');
        }
    }

    /**
     * Version appended to the URL of a module asset.
     *
     * Browsers otherwise keep the copy they cached under the same URL, sometimes for a year,
     * and run the previous script after an update. Prestashop accepts it as from 8.0 only :
     * before, the back office looks for a file named with the query string and drops it, and
     * registerJavascript() has no version parameter. On the front office it is left out when
     * the theme combines its scripts ("Smart cache") : the combining step then looks for a file
     * named with the version, drops the script, and the upgrade renews that cache anyway.
     *
     * @param string $relativePath Path of the asset inside the module
     *
     * @return string
     */
    private function getAssetVersion($relativePath)
    {
        return $this->version.'.'.(int) @filemtime(_PS_MODULE_DIR_.$this->name.'/'.$relativePath);
    }

    /**
     * @param array $params
     */
    public function hookDisplayHeader($params)
    {
        $this->hookHeader($params);
    }

    /**
     * @param array $params
     */
    public function hookBackOfficeHeader($params)
    {
        $moduleName = Tools::getValue('module_name');
        $moduleName = (false === $moduleName ? Tools::getValue('configure') : $moduleName);

        if ($moduleName === $this->name) {
            $versioned = version_compare(_PS_VERSION_, '8.0.0', '>=');
            $this->context->controller->addJS($this->_path.'views/js/back.js'.($versioned ? '?v='.$this->getAssetVersion('views/js/back.js') : ''));
            $this->context->controller->addCSS($this->_path.'views/css/back.css'.($versioned ? '?v='.$this->getAssetVersion('views/css/back.css') : ''));
            if (version_compare(_PS_VERSION_, '1.6', '<')) {
                $this->context->controller->addCSS($this->_path.'views/css/back-1.5.css');
            }
        }
    }

    public function hookDisplayBackOfficeHeader($params)
    {
        $this->hookBackOfficeHeader($params);
    }

    /**
     * @param array $params
     */
    public function hookPaymentOptions($params)
    {
        if (!$this->active) {
            return;
        }
        if (!$this->checkCurrency($params['cart'])) {
            return;
        }

        $this->companyStatus = new DigitealCompanyStatus();
        if (!$this->companyStatus->getModuleReady() || !$this->companyStatus->canReceiveFunds() || !$this->companyStatus->hasSelectedIban() || count($this->companyStatus->getPaymentMethodsAsArray()) <= 0) {
            return;
        }

        if (Configuration::get('KD_SPLIT_PAYMENT_METHODE')) {
            return $this->getPaymentOptions();
        } else {
            $digitealPaymentOption = new PrestaShop\PrestaShop\Core\Payment\PaymentOption();
            $digitealPaymentOption->setModuleName($this->name)
                ->setCallToActionText($this->l('Pay online'))
                ->setAction($this->context->link->getModuleLink($this->name, 'redirect', [], true));

            $logo = $this->getPaymentLogo();
            if (!is_null($logo)) {
                $digitealPaymentOption->setLogo(Media::getMediaPath($logo));
            }

            return [$digitealPaymentOption];
        }
    }

    /**
     * @param array $params
     */
    public function hookPaymentReturn($params)
    {
        if (version_compare(_PS_VERSION_, '1.7', '<')) {
            $order = isset($params['order']) ? $params['order'] : $params['objOrder'];

            if (!$this->active || ($order->module != $this->name)) {
                return;
            }

            $state = $order->getCurrentState();
            if (in_array($state, [Configuration::get('PS_OS_PAYMENT'), Configuration::get('PS_OS_OUTOFSTOCK'), Configuration::get('PS_OS_OUTOFSTOCK_UNPAID')])) {
                $smartVars = [
                    'total_to_pay' => $this->formatPrice($params['total_to_pay'], $params['currencyObj']),
                    'status'       => 'ok',
                    'id_order'     => $order->id,
                ];
                if (isset($order->reference) && !empty($order->reference)) {
                    $smartVars['reference'] = $order->reference;
                }
                $this->smarty->assign($smartVars);
            } else {
                $this->smarty->assign('status', 'failed');
            }

            return $this->display(__FILE__, 'payment_return.tpl');
        }
    }

    /**
     * Format a price for display, whatever the Prestashop version.
     *
     * Tools::displayPrice() was removed in Prestashop 9.0.0; the Locale API that replaces it
     * only exists as from 1.7.6, hence the runtime check rather than a version_compare().
     *
     * @param float               $price
     * @param Currency|string|int $currency
     *
     * @return string
     */
    private function formatPrice($price, $currency)
    {
        if (method_exists('Tools', 'displayPrice')) {
            return Tools::displayPrice($price, $currency, false);
        }

        return $this->context->getCurrentLocale()->formatPrice(
            (float) $price,
            is_object($currency) ? $currency->iso_code : (string) $currency
        );
    }

    /**
     * @param $params
     *
     * @return array|void
     */
    public function hookDisplayPaymentEU($params)
    {
        if (!$this->active) {
            return;
        }

        // Currency support.
        if (!$this->checkCurrency($params['cart'])) {
            return;
        }

        $this->companyStatus = new DigitealCompanyStatus();
        if (!$this->companyStatus->getModuleReady() || !$this->companyStatus->canReceiveFunds() || !$this->companyStatus->hasSelectedIban() || count($this->companyStatus->getPaymentMethodsAsArray()) <= 0) {
            return;
        }

        $payment_options = [
            'cta_text' => $this->l('Pay online'),
            'action'   => $this->context->link->getModuleLink($this->name, 'redirect', [], true),
        ];
        $logo = $this->getPaymentLogo();

        if (!is_null($logo)) {
            $payment_options['logo'] = $logo;
        }

        return $payment_options;
    }

    public function hookPayment($params)
    {
        if (!$this->active) {
            return;
        }

        // Currency support.
        if (!$this->checkCurrency($params['cart'])) {
            return;
        }

        $this->companyStatus = new DigitealCompanyStatus();
        if (!$this->companyStatus->getModuleReady() || !$this->companyStatus->canReceiveFunds() || !$this->companyStatus->hasSelectedIban() || count($this->companyStatus->getPaymentMethodsAsArray()) <= 0) {
            return;
        }

        $payment_options = [
            'cta_text' => $this->l('Pay online'),
            'action'   => $this->context->link->getModuleLink($this->name, 'redirect', [], true),
        ];
        $logo = $this->getPaymentLogo();
        if (!is_null($logo)) {
            $payment_options['logo'] = $logo;
        }

        $this->smarty->assign($payment_options);

        return $this->display(__FILE__, 'payment.tpl');
    }

    /**
     * Can the cart be paid with Digiteal in its currency ?
     *
     * Besides the currencies the merchant allowed for the module, the cart has to be in euros :
     * the Digiteal pay button takes no currency, and a notification whose currency differs from
     * the cart's is refused, which would leave a paid cart without an order.
     *
     * @param $cart
     *
     * @return bool
     */
    public function checkCurrency($cart)
    {
        $currency_order = new Currency($cart->id_currency);
        if ('EUR' !== strtoupper((string) $currency_order->iso_code)) {
            return false;
        }
        $currencies_module = $this->getCurrency($cart->id_currency);
        if (is_array($currencies_module)) {
            foreach ($currencies_module as $currency_module) {
                if ($currency_order->id == $currency_module['id_currency']) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get the payment options available based on the company's status.
     *
     * @return array An array of PaymentOption objects representing the available payment methods
     */
    private function getPaymentOptions()
    {
        $paymentMethods = $this->companyStatus->getPaymentMethodsAsArray();
        if (count($paymentMethods) > 0) {
            $digitealPaymentOptions = [];
            foreach ($paymentMethods as $paymentMethod) {
                $digitealPaymentOption = new PrestaShop\PrestaShop\Core\Payment\PaymentOption();
                $digitealPaymentOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay by').' '.strtolower(str_replace('_', ' ', $paymentMethod)))
                    ->setAction($this->context->link->getModuleLink($this->name, 'redirect', ['paymentMethod' => $paymentMethod], true));

                $logo = $this->getPaymentLogo($paymentMethod);
                if (!is_null($logo)) {
                    $digitealPaymentOption->setLogo(Media::getMediaPath($logo));
                }
                $digitealPaymentOptions[] = $digitealPaymentOption;
            }

            return $digitealPaymentOptions;
        }

        return [];
    }

    /**
     * @return null|string payment logo URL
     */
    protected function getPaymentLogo($paymentMethod = null)
    {
        if (isset($this->companyStatus)) {
            $payment_logos = $this->companyStatus->getPaymentMethodsLogos();
            if (!is_null($payment_logos)) {
                if (is_null($paymentMethod)) {
                    $file = _PS_MODULE_DIR_.$this->name.'/views/img/logos/'.$payment_logos.'.svg';
                    if (!file_exists($file)) {
                        $payment_methods = $this->companyStatus->getPaymentMethodsAsArray();
                        if (count($payment_methods) > 0) {
                            DigitealPaymentMethod::generateLogosFile($file, $payment_methods);
                        }
                    }
                    if (version_compare(_PS_VERSION_, '1.6', '<')) {
                        return Tools::getProtocol().Tools::getMediaServer($file).'/modules/'.$this->name.'/views/img/logos/'.$payment_logos.'.svg';
                    } else {
                        return Media::getMediaPath($file);
                    }
                } else {
                    $filename = DigitealPaymentMethod::getPaymentMethodLogo($paymentMethod);
                    $file = _PS_MODULE_DIR_.$this->name.'/views/img/logos/'.$filename;
                    if (version_compare(_PS_VERSION_, '1.6', '<')) {
                        return Tools::getProtocol().Tools::getMediaServer($file).'/modules/'.$this->name.'/views/img/logos/'.$filename;
                    } else {
                        return Media::getMediaPath($file);
                    }
                }
            }
        }

        return null;
    }

    /**
     * URL the configuration wizard has to post to.
     *
     * Up to Prestashop 8 the module manager went through PrestaShop\PrestaShop\Adapter\LegacyContext,
     * which instantiated a legacy AdminController and therefore filled AdminController::$currentIndex.
     * Prestashop 9 renders the configure page from a pure Symfony controller and never sets that
     * static, so the historical value would build the broken action "&configure=digiteal&token=...".
     *
     * On Prestashop 9 the route admin_module_configure_action accepts both GET and POST, so posting
     * back to the current URL simply re-enters it and getContent() receives the submitted data. That
     * URL must be kept as is because it carries the _token query parameter that
     * TokenizedUrlsListener requires on every back office request.
     *
     * @param array $params Extra query parameters to append
     *
     * @return string
     */
    private function getConfigurationUrl($params = [])
    {
        if (!empty(AdminController::$currentIndex)) {
            $url = AdminController::$currentIndex.'&configure='.$this->name
                .'&token='.Tools::getAdminTokenLite('AdminModules');
        } else {
            $requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
            $url = preg_replace('/[^A-Za-z0-9_\-.~:\/?#\[\]@!$&\'()*+,;=%]/', '', $requestUri);
        }

        foreach ($params as $key => $value) {
            $url .= (strpos($url, '?') === false ? '?' : '&').rawurlencode($key);
            if (null !== $value) {
                $url .= '='.rawurlencode($value);
            }
        }

        return $url;
    }

    /**
     * Keep only the characters a VAT number is made of, as Digiteal looks companies up by the
     * compact form (BE0000000097) and the value ends up in URLs and in the configuration page.
     *
     * @param mixed $vatNumber
     *
     * @return string
     */
    private static function normalizeVatNumber($vatNumber)
    {
        return Tools::substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $vatNumber)), 0, 20);
    }

    /**
     * Should the configuration page ask for the Digiteal credentials of a configured shop ?
     *
     * Asked as long as no notification carrying the credentials has arrived : a pair Digiteal
     * confirmed may still have been registered with the account of another company, whose
     * webhooks then received the notifications of this shop. Entering the credentials of the
     * right account again is the only way to fix it.
     *
     * @return bool
     */
    private function isWebhookCredentialsRequested()
    {
        $auth = new DigitealWebhookAuth();

        return !$auth->isRequired();
    }

    /**
     * Message for a Digiteal account that belongs to another company than the configured one.
     *
     * @param string $email
     * @param string $otherCompanyVat
     *
     * @return string
     */
    private function getOtherCompanyMessage($email, $otherCompanyVat)
    {
        return sprintf(
            $this->l('The Digiteal account %1$s belongs to the company with VAT number %2$s, not to the company configured in this module (%3$s). Enter the email address and password of an account of the company %3$s.'),
            $email,
            $otherCompanyVat,
            $this->companyStatus->getVatNumber()
        );
    }

    /**
     * Push the webhook credentials from the settings page of a configured shop.
     *
     * Before 1.0.7 a configured shop had no field left for the Digiteal credentials : the
     * only way to push the pair was to reset the whole configuration. Nothing happens unless
     * a password was typed, so that updating the IBAN alone never calls Digiteal with stale
     * or autofilled credentials, which Digiteal answers by locking the account after a few
     * attempts.
     *
     * @param array $smartyVars
     */
    private function secureWebhookFromSettings(&$smartyVars)
    {
        $password = (string) Tools::getValue('contactPersonPassword');
        if ('' === $password || !$this->companyStatus->getModuleReady() || !$this->isWebhookCredentialsRequested()) {
            return;
        }

        $email = trim((string) Tools::getValue('contactPersonEmail'));
        if (!Validate::isEmail($email)) {
            $smartyVars['messageError'] = $this->l('Please, make sure you have filled in the right information.');

            return;
        }

        $validation = $this->getWebhookValidationLink();
        $error = $this->getWebhookErrorLink();
        if (!DigitealWebhookAuth::isSecureUrl($validation) || !DigitealWebhookAuth::isSecureUrl($error)) {
            $smartyVars['messageError'] = $this->l('Your shop is not served over HTTPS : Digiteal would send these credentials unencrypted, so they have not been sent. Enable SSL in the general settings of your shop, then enter them again.');

            return;
        }

        $otherCompanyVat = null;
        $registered = $this->companyStatus->generateWebhookConfiguration($validation, $error, $email, $password, $otherCompanyVat);
        if ($registered) {
            $this->companyStatus->setWebhookValidationUrl($validation);
            $this->companyStatus->setWebhookErrorUrl($error);
            $this->companyStatus->save();
        } elseif (null !== $otherCompanyVat) {
            $smartyVars['messageError'] = $this->getOtherCompanyMessage($email, $otherCompanyVat);

            return;
        }

        $auth = new DigitealWebhookAuth();
        if ($registered && $auth->isConfirmed()) {
            $smartyVars['messageSuccess'] = $this->l('Your Digiteal credentials are registered. Payment notifications will be verified as soon as the first one carrying them arrives.');
        } else {
            $smartyVars['messageError'] = $this->l('Digiteal did not confirm the new credentials. Check the email address and password of your Digiteal account before trying again.');
        }
    }

    /**
     * Warning to display when Digiteal does not authenticate the notifications it sends.
     *
     * The webhook records the order and marks it paid out of the posted payload alone, so an
     * unauthenticated webhook lets anybody have an order recorded as paid. The credentials can
     * only be pushed to Digiteal with those of the merchant, which the module never stores :
     * shops configured before this mechanism existed therefore have to enter them in this
     * page once. A shop without SSL is told so first : the credentials are never pushed for
     * an http:// notification URL.
     *
     * @return string|null
     */
    private function getWebhookAuthWarning()
    {
        if (!$this->companyStatus->getModuleReady()) {
            return null;
        }

        if (!DigitealWebhookAuth::isSecureUrl($this->getWebhookValidationLink())) {
            return $this->l('Security : your shop is not served over HTTPS, so Digiteal sends the payment notifications unencrypted and the module cannot have them authenticated. Enable SSL in the general settings of your shop, then come back to this page.');
        }

        $auth = new DigitealWebhookAuth();

        if ($auth->isRequired()) {
            return null;
        }

        if (!$auth->isConfirmed()) {
            return $this->l('Security : Digiteal does not authenticate the payment notifications it sends to your shop, which means anyone could have an order recorded as paid. Enter the email address and password of your Digiteal account below, then click "Update" to close that hole.');
        }

        return sprintf(
            $this->l('Your Digiteal credentials are registered with the account %s, but no payment notification carrying them has arrived yet : until then, notifications are still accepted without verification. If this message remains after a payment, enter again below the email address and password of an account of this company, then contact Digiteal if nothing changes.'),
            $this->companyStatus->getContactPersonEmail()
        );
    }

    /**
     * URL Digiteal has to call for a PAYMENT_INITIATED notification.
     *
     * Served by a front controller rather than by modules/digiteal/validation.php : as from
     * Prestashop 9.0.0 the core ships a modules/.htaccess that denies direct access to .php files,
     * which turns the legacy URL into a 403 and prevents any order from being created.
     *
     * @return string
     */
    public function getWebhookValidationLink()
    {
        return $this->context->link->getModuleLink($this->name, 'notify', [], true);
    }

    /**
     * URL Digiteal has to call for a PAYMENT_INITIATION_ERROR notification.
     *
     * @return string
     */
    public function getWebhookErrorLink()
    {
        return $this->context->link->getModuleLink($this->name, 'notifyerror', [], true);
    }

    /**
     * Keep the stored notification URLs aligned with what this PrestaShop version serves.
     *
     * @return void
     */
    public function syncWebhookUrls()
    {
        if (!$this->companyStatus instanceof DigitealCompanyStatus) {
            $this->companyStatus = new DigitealCompanyStatus();
        }

        if (!$this->companyStatus->getModuleReady()) {
            return;
        }

        $validation = $this->getWebhookValidationLink();
        $error = $this->getWebhookErrorLink();

        if ($this->companyStatus->getWebhookValidationUrl() === $validation
            && $this->companyStatus->getWebhookErrorUrl() === $error) {
            return;
        }

        $this->companyStatus->setWebhookValidationUrl($validation);
        $this->companyStatus->setWebhookErrorUrl($error);
        $this->companyStatus->save();
    }

    /**
     * @throws PrestaShopException
     *
     * @return false|string
     */
    public function getContent()
    {
        $this->companyStatus = new DigitealCompanyStatus();
        $this->syncWebhookUrls();

        $smartyVars = [
            'digiteal_description' => $this->description,
            'form_action'          => $this->getConfigurationUrl(),
            'reinit_module'        => $this->getConfigurationUrl([self::REINITIALIZE_MODULE => null]),
            'reinit_submit'        => self::REINITIALIZE_MODULE,
        ];

        $nextStep = 1;

        if (Tools::isSubmit(self::REINITIALIZE_MODULE)) {
            $this->companyStatus->emptyAndReload();
            $webhookAuth = new DigitealWebhookAuth();
            $webhookAuth->reset();
            $smartyVars['messageSuccess'] = $this->l('The module has been successfully reset.');
        } elseif (Tools::isSubmit(self::SUBMIT_STEP_1)) {
            if (Tools::getIsset('vatNumber')) {
                $kdmode = (int) (Tools::getValue('kdmode') == 0 ? 0 : 1);
                $this->companyStatus->setMode($kdmode);
                $this->companyStatus->setVatNumber(self::normalizeVatNumber(Tools::getValue('vatNumber')));
                $this->companyStatus->save();
            }
        } elseif (Tools::isSubmit(self::SUBMIT_STEP_2)) {
            if (Tools::getIsset('vatNumber') && Tools::getIsset('companyName')
                && Tools::getIsset('contactPersonEmail')) {
                $vatNumber = self::normalizeVatNumber(Tools::getValue('vatNumber'));
                $contactPersonEmail = trim((string) Tools::getValue('contactPersonEmail'));
                if ($vatNumber !== $this->companyStatus->getVatNumber()) {
                    //Do nothing : this means that user force VAT in source code. This should never occur.
                } elseif (!Validate::isEmail($contactPersonEmail)) {
                    $smartyVars['messageError'] = $this->l('Please, make sure you have filled in the right information.');
                } else {
                    $this->companyStatus->setCompanyName(Tools::substr(trim(strip_tags((string) Tools::getValue('companyName'))), 0, 128));
                    $this->companyStatus->setContactPersonEmail($contactPersonEmail);
                    $postPaymentMethods = [];
                    $paymentMethods = DigitealPaymentMethod::getMethods();
                    foreach ($paymentMethods as $paymentMethod) {
                        if (Tools::getIsset('paymentMethods_'.strtolower($paymentMethod))
                            && strtoupper((string) Tools::getValue('paymentMethods_'.strtolower($paymentMethod))) === $paymentMethod) {
                            $postPaymentMethods[] = $paymentMethod;
                        }
                    }
                    $postPaymentMethods = json_encode($postPaymentMethods);
                    $this->companyStatus->setPaymentMethods($postPaymentMethods);
                    $this->companyStatus->generateCompanyRegistrationLink();
                    $this->companyStatus->save();
                }
            }
        } elseif (Tools::isSubmit(self::SUBMIT_STEP_5)) {
            if (Tools::getIsset('contactPersonEmail') && Tools::getIsset('contactPersonPassword')) {
                $webhookValidationLink = $this->getWebhookValidationLink();
                $webhookErrorLink = $this->getWebhookErrorLink();
                $contactPersonEmail = trim((string) Tools::getValue('contactPersonEmail'));
                $otherCompanyVat = null;
                if ($this->companyStatus->generateWebhookConfiguration(
                    $webhookValidationLink,
                    $webhookErrorLink,
                    $contactPersonEmail,
                    (string) Tools::getValue('contactPersonPassword'),
                    $otherCompanyVat
                )) {
                    $this->companyStatus->setWebhookValidationUrl($webhookValidationLink);
                    $this->companyStatus->setWebhookErrorUrl($webhookErrorLink);
                    $this->companyStatus->setModuleReady(true);
                    $this->companyStatus->save();
                } elseif (null !== $otherCompanyVat) {
                    $smartyVars['messageError'] = $this->getOtherCompanyMessage($contactPersonEmail, $otherCompanyVat);
                }
            }
        } elseif (Tools::isSubmit(self::SUBMIT_STEP_6)) {
            if ($this->companyStatus->checkRestStatus()) {
                $smartyVars['messageSuccess'] = $this->l('The information has been updated.');
                if (Tools::getIsset('selectedIban')) {
                    $ibans = $this->companyStatus->getIbansAsArray();
                    $iban = Tools::getValue('selectedIban');
                    if (in_array($iban, $ibans)) {
                        $this->companyStatus->setSelectedIban($iban);
                        $this->companyStatus->save();
                    }
                }
                $splitPaymentMethods = Tools::getValue('splitPaymentMethods', true);
                Configuration::updateValue('KD_SPLIT_PAYMENT_METHODE', (bool) $splitPaymentMethods);
            }
            $this->secureWebhookFromSettings($smartyVars);
        }

        if ($this->companyStatus->getModuleReady()) {
            $nextStep = 6;
        } else {
            if ($this->companyStatus->hasVatNumber()) {
                if ($this->companyStatus->checkRestStatus()) {
                    if ($this->companyStatus->isCompanyFound()) {
                        if ($this->companyStatus->getCanReceiveFunds()) {
                            $nextStep = 5;
                        } else {
                            $nextStep = 4;
                        }
                    } else {
                        $nextStep = 2;
                        if ($this->companyStatus->hasCompanyRegistrationLink()) {
                            $nextStep = 3;
                        }
                    }
                } else {
                    $smartyVars['messageError'] = $this->l('Please, make sure you have filled in the right information.');
                }
            }
        }

        $webhookWarning = $this->getWebhookAuthWarning();
        if (null !== $webhookWarning) {
            $smartyVars['messageWarning'] = $webhookWarning;
        }

        $smartyVars['kdmode'] = $this->companyStatus->getMode();

        if ($nextStep === 1) {
            $smartyVars['settings_step'] = 1;
            $smartyVars['submit_name'] = self::SUBMIT_STEP_1;
            $smartyVars['submit_label'] = $this->l('Start the status check');
            $smartyVars['inputs'] = $this->getInputsStep1();
        } elseif ($nextStep === 2) {
            $smartyVars['settings_step'] = 2;
            $smartyVars['submit_name'] = self::SUBMIT_STEP_2;
            $smartyVars['submit_label'] = $this->l('Generate registration link');
            $smartyVars['inputs'] = $this->getInputsStep2();
        } elseif ($nextStep === 3) {
            $smartyVars['settings_step'] = 3;
            $smartyVars['inputs'] = $this->getInputsStep3();
        } elseif ($nextStep === 4) {
            $smartyVars['settings_step'] = 4;
            $smartyVars['inputs'] = $this->getInputsStep4();
        } elseif ($nextStep === 5) {
            $smartyVars['settings_step'] = 5;
            $smartyVars['submit_name'] = self::SUBMIT_STEP_5;
            $smartyVars['submit_label'] = $this->l('Finalize the configuration');
            $smartyVars['inputs'] = $this->getInputsStep5();
        } elseif ($nextStep === 6) {
            $smartyVars['settings_step'] = 6;
            $smartyVars['submit_name'] = self::SUBMIT_STEP_6;
            $smartyVars['submit_label'] = $this->l('Update');
            $smartyVars['inputs'] = $this->getInputsStep6();
        }

        $this->smarty->assign($smartyVars);

        return $this->display(__FILE__, 'views/templates/admin/settings.tpl');
    }

    /**
     * @return array[]
     */
    protected function getInputsStep1()
    {
        return [
            [
                'type'    => ((version_compare(_PS_VERSION_, '1.6', '<')) ? 'radio' : 'switch'),
                'label'   => $this->l('Mode Test'),
                'name'    => 'kdmode',
                'is_bool' => true,
                'value'   => $this->companyStatus->getMode(),
                'values'  => [
                    [
                        'id'    => 'kdmode_on',
                        'value' => 1,
                        'label' => $this->l('Enable'),
                    ],
                    [
                        'id'    => 'kdmode_off',
                        'value' => 0,
                        'label' => $this->l('Disable'),
                    ],
                ],
            ],
            [
                'type'     => 'text',
                'label'    => $this->l('VAT number'),
                'name'     => 'vatNumber',
                'desc'     => $this->l('The intra-community VAT number of your company.'),
                'value'    => $this->companyStatus->getVatNumber(),
                'required' => true,
            ],
        ];
    }

    /**
     * @return array
     */
    protected function getInputsStep2()
    {
        return [
            [
                'type'  => 'hidden',
                'name'  => 'integratorID',
                'value' => $this->companyStatus->getKpiid(),
            ],
            [
                'type'     => 'text',
                'label'    => $this->l('VAT number'),
                'name'     => 'vatNumber',
                'desc'     => $this->l('The intra-community VAT number of your company.'),
                'value'    => $this->companyStatus->getVatNumber(),
                'disabled' => true,
            ],
            [
                'type'     => 'text',
                'label'    => $this->l('Name of the company'),
                'name'     => 'companyName',
                'desc'     => $this->l('Your company name as it will appear in Digiteal.'),
                'value'    => $this->companyStatus->getCompanyName(),
                'required' => true,
            ],
            [
                'type'     => 'text',
                'label'    => $this->l('Email'),
                'name'     => 'contactPersonEmail',
                'desc'     => $this->l('The email address of the main contact.'),
                'value'    => $this->companyStatus->getContactPersonEmail(),
                'required' => true,
            ],
            [
                'type'     => 'paymentMethod',
                'label'    => $this->l('Payment methods available at Digiteal :'),
                'name'     => 'paymentMethods',
                'values'   => DigitealPaymentMethod::getMethods(),
                'required' => false,
                'disabled' => true,
            ],
        ];
    }

    /**
     * @return array[]
     */
    protected function getInputsStep3()
    {
        return [
            [
                'type'  => 'link',
                'label' => $this->l('Your registration form'),
                'name'  => $this->l('Go to the form'),
                'value' => $this->companyStatus->getCompanyRegistrationLink(),
            ],
        ];
    }

    /**
     * @return array
     */
    protected function getInputsStep4()
    {
        return [];
    }

    /**
     * @return array[]
     */
    protected function getInputsStep5()
    {
        return [
            [
                'type'     => 'text',
                'label'    => $this->l('Email'),
                'name'     => 'contactPersonEmail',
                'desc'     => $this->l('The email address of your account with Digiteal.'),
                'value'    => $this->companyStatus->getContactPersonEmail(),
                'required' => true,
            ],
            [
                'type'     => 'password',
                'label'    => $this->l('Password'),
                'name'     => 'contactPersonPassword',
                'desc'     => $this->l('Your Digiteal account password.'),
                'required' => true,
            ],
            [
                'type' => 'alert',
                'desc' => $this->l('Your password is not stored on your website. The authentication information you provide in this form is used to finalize the configuration and will not be needed again.'),
            ],
        ];
    }

    /**
     * @return array
     */
    protected function getInputsStep6()
    {
        $return = [];
        if ($this->isWebhookCredentialsRequested()) {
            $return[] = [
                'type'     => 'text',
                'label'    => $this->l('Email'),
                'name'     => 'contactPersonEmail',
                'desc'     => $this->l('The email address of your account with Digiteal.'),
                'value'    => $this->companyStatus->getContactPersonEmail(),
                'required' => false,
            ];
            $return[] = [
                'type'     => 'password',
                'label'    => $this->l('Password'),
                'name'     => 'contactPersonPassword',
                'desc'     => $this->l('Your Digiteal account password.'),
                'required' => false,
            ];
        }
        if (count($this->companyStatus->getPaymentMethodsAsArray()) <= 0) {
            $return[] = [
                'type' => 'alert',
                'desc' => $this->l('Your module is not active because you do not have any payment methods activated. Please contact the Digiteal team to activate one of them').' (support@digiteal.eu or <a href="http://support.digiteal.eu" target="_blank">http://support.digiteal.eu</a>) '.$this->l('and click "Update" button.'),
            ];
        } elseif (!$this->companyStatus->hasSelectedIban()) {
            $return[] = [
                'type' => 'alert',
                'desc' => $this->l('Your module is not active because you do not have an IBAN selected. Select one in the list below and click on the "Update" button.'),
            ];
        } else {
            $return[] = [
                'type' => 'reinsurance',
                'desc' => $this->l('Congratulations! The payment module is active on your store and you are ready to receive payments with Digiteal.'),
            ];
        }
        $return[] = [
            'type'     => 'ibans',
            'label'    => $this->l('IBAN selected:'),
            'name'     => 'selectedIban',
            'selected' => $this->companyStatus->getSelectedIban(),
            'values'   => $this->companyStatus->getIbansAsArray(),
            'required' => false,
        ];
        $return[] = [
            'type'     => ((version_compare(_PS_VERSION_, '1.6', '<')) ? 'radio' : 'switch'),
            'label'    => $this->l('Payment methods shown separately:'),
            'name'     => 'splitPaymentMethods',
            'is_bool'  => true,
            'value'    => Configuration::get('KD_SPLIT_PAYMENT_METHODE'),
            'values'   => [
                [
                    'id'    => 'splitPaymentMethods_on',
                    'value' => 1,
                    'label' => $this->l('Enable'),
                ],
                [
                    'id'    => 'splitPaymentMethods_off',
                    'value' => 0,
                    'label' => $this->l('Disable'),
                ],
            ],
        ];
        $return[] = [
            'type'     => 'paymentMethod',
            'label'    => $this->l('The payment methods activated on your store are :'),
            'name'     => 'paymentMethods',
            'values'   => $this->companyStatus->getPaymentMethodsAsArray(),
            'required' => false,
            'disabled' => true,
        ];

        return $return;
    }
}
