/**
 * NOTICE OF LICENSE
 *
 * Digiteal for PrestaShop is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/afl-3.0.php
 *
 * @author    SARL KIXELL (https://kixell.fr)
 * @copyright Copyright © 2021 - SARL Kixell
 * @license   https://opensource.org/licenses/afl-3.0.php Academic Free License (AFL 3.0)
 * @package   digiteal
 * @version   1.0.7
 */
(function(){"use strict";(function(t,s){var n=document,a=null,i=null,o="",l=!0,r=null,d=parseInt(t("#digiteal_elapsed_time").text()),f=function(e){return e?decodeURIComponent(window.atob(e)):!1},u=function(){a&&l&&(l=!1,t.ajax({cache:!1,type:"POST",url:a,data:o?{token:o}:{},dataType:"json",success:function(e){e.elapsed!==s?parseInt(e.elapsed)>=0&&(t("#digiteal_elapsed_time").empty().html(e.elapsed),a=a.replace("elapsed="+d,"elapsed="+e.elapsed),d=parseInt(e.elapsed),l=!0):e.redirect!==s?(clearInterval(r),window.location.href=e.redirect):(clearInterval(r),window.location.href=i)},error:function(e,m,v){l=!0,d--,d<=0&&(clearInterval(r),i&&(window.location.href=i))}}))},_=function(){try{a=f(t("#digiteal_elapsed_time").data("url")),i=f(t("#digiteal_elapsed_time").data("default")),o=t("#digiteal_elapsed_time").attr("data-token")||""}catch(e){}},p=function(){r=setInterval(u,1e3)},c=function(){_(),a&&p()};n.readyState!=="loading"?c():n.addEventListener?n.addEventListener("DOMContentLoaded",c,!1):n.attachEvent("onreadystatechange",c)})(jQuery)})();
