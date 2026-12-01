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

/**
 * 1.0.7 removes what is left of the roadmap feature on shops coming from 1.0.4 or earlier.
 *
 * Installing a newer package over an existing module only adds and replaces files : the
 * AdminDigitealRoadmap controller of 1.0.4 stayed on disk, its back office tab stayed
 * registered, and it still fetched a remote page with the shop name and echoed it unfiltered
 * into the back office.
 *
 * The webhook password stored in clear by 1.0.6 is replaced by its digest, which is all the
 * module needs to check the notifications.
 *
 * It also invalidates the theme's combined JavaScript and CSS files : with "Smart cache" on,
 * Prestashop keeps serving the front.js bundled before the upgrade, which polls the waiting
 * page without the cart token that 1.0.7 now expects in the request body.
 *
 * Nothing here may block the upgrade : every step is best effort.
 *
 * @param Digiteal $module
 *
 * @return bool
 */
function upgrade_module_1_0_7($module)
{
    try {
        $idTab = (int) Tab::getIdFromClassName('AdminDigitealRoadmap');
        if ($idTab) {
            $tab = new Tab($idTab);
            $tab->delete();
        }
    } catch (Exception $e) {
    }

    Configuration::deleteByName('KD_ROADMAP');
    Configuration::deleteByName('KD_ENABLE_ROADMAP');
    Configuration::deleteByName('KD_WEBHOOKAUTHREJECTED');

    $webhookPassword = (string) Configuration::getGlobalValue('KD_WEBHOOKPASSWORD');
    if ('' !== $webhookPassword && 0 !== strpos($webhookPassword, 'sha256:')) {
        Configuration::updateGlobalValue('KD_WEBHOOKPASSWORD', 'sha256:'.hash('sha256', $webhookPassword));
    }

    $controller = _PS_MODULE_DIR_.'digiteal/controllers/admin/AdminDigitealRoadmapController.php';
    if (file_exists($controller) && is_writable($controller)) {
        @unlink($controller);
    }

    foreach (['clearSf2Cache', 'clearSmartyCache', 'clearXMLCache'] as $method) {
        if (method_exists('Tools', $method)) {
            try {
                Tools::$method();
            } catch (Exception $e) {
            }
        }
    }

    if (class_exists('Media') && method_exists('Media', 'clearCache')) {
        try {
            Media::clearCache();
        } catch (Exception $e) {
        } catch (Throwable $e) {
        }
    }

    try {
        foreach (['PS_CCCJS_VERSION', 'PS_CCCCSS_VERSION'] as $key) {
            Configuration::updateGlobalValue($key, (int) Configuration::getGlobalValue($key) + 1);
            foreach (Shop::getShops(false, null, true) as $idShop) {
                if (Configuration::hasKey($key, null, null, (int) $idShop)) {
                    Configuration::updateValue($key, (int) Configuration::get($key, null, null, (int) $idShop) + 1, false, null, (int) $idShop);
                }
            }
        }
    } catch (Exception $e) {
    }

    if (defined('_PS_CACHE_DIR_')) {
        $classIndex = _PS_CACHE_DIR_.'class_index.php';
        if (file_exists($classIndex) && is_writable($classIndex)) {
            @unlink($classIndex);
        }
    }

    return true;
}
