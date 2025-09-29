<?php

namespace App\Enums;

enum AddinsEnumCL: int
{
    // Addins de Chile
    case CustomEmails = 1; // MailsPersonalizados
    case IntegrationNotificationsTN = 2; // NotificacionesIntegracionTN
    case IntegrationNotificationsML = 3; // NotificacionesIntegracionML
    case CustomPermissions = 4; // PermisosPersonalizados
    case AutomaticDebits = 5; // DebitosAutomaticos
    case SellersApp = 6; // App Vendedores
    case WordpressPlugin = 7; // Plugin Wordpress
    case PrestaShopPlugin = 10; // Plugin PrestaShop
    case MagentoPlugin = 13; // Plugin Magento
    case OpenCartPlugin = 16; // Plugin OpenCart
    case TwoExtraRUTs = 17; // 2 RUTs extras
    case FiveExtraRUTs = 18; // 5 RUTs extras
    case FiveAdditionalUsers = 19; // 5 Usuarios adicionales extras
    case TenAdditionalUsers = 20; // 10 Usuarios adicionales extras
    case PackOf5000SKUs = 21; // Pack de 5000 SKUs
    case AdditionalTiendanubeMeLiAccount = 22; // Cuenta adicional de Tiendanube/MeLi
    case PosOffline = 23; // PosOffline
    case CustomsImport = 24; // ImportacionAduana
    case IntegrationNotificationsJS = 25; // NotificacionesIntegracionJS
    case PluginFalabella = 26; // Plugin Falabella
    case IntegrationFacturacionStockPrecios = 27; // IntegracionFacturacionStockPrecios
    case UsuariosAdicionales = 28; // UsuariosAdicionales
    case IntegrationShopee = 29; // IntegracionShopee
    case IntegrationNotificationsFB = 30; // NotificacionesIntegracionFB
    case PackCUITSadicionales = 31; // PackCUITSadicionales
    case IntegrationNotificationsMultivende = 32; // NotificacionesIntegracionMultivende
    case IntegrationNotificationsRipley = 34; // NotificacionesIntegracionRipley
    case IntegrationNotificationsParis = 35; // NotificacionesIntegracionParis
    case IntegrationShopify = 36; // NotificacionesIntegracionShopify
    case IntegrationWalmart = 37; // NotificacionesIntegracionWalmart
    case OneExtraRUT = 39; // 1 RUT extra
}
