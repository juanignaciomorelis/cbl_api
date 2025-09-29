<?php

namespace App\Enums;

enum AddinsEnumPY: int
{
    // Addins de Paraguay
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
    case UsuariosAdicionales = 25; // UsuariosAdicionales
    case IntegrationFacturacionStockPrecios = 26; // IntegracionFacturacionStockPrecios
    case PackCUITSadicionales = 27; // PackCUITSadicionales
    case IntegrationNotificationsFenicio = 28; // NotificacionesFenicio
    case AutomaticBilling = 33; // FacturacionAutomatica
    case IntegrationShopify = 36; // NotificacionesIntegracionShopify
}
