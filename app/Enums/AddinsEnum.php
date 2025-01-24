<?php

namespace App\Enums;

enum AddinsEnum: int
{
    case CustomEmails = 1;
    case IntegrationNotificationsTN = 2;
    case IntegrationNotificationsML = 3;
    case IntegrationNotificationsSP = 26;
    case CustomPermissions = 4;
    case AutomaticDebits = 5;
    case SellersApp = 6;
    case WordpressPlugin = 7;
    case PrestaShopPlugin = 10;
    case MagentoPlugin = 13;
    case OpenCartPlugin = 16;
    case TwoExtraCUITs = 17;
    case FiveExtraCUITs = 18;
    case FiveAdditionalUsers = 19;
    case TenAdditionalUsers = 20;
    case PackOf5000SKUs = 21;
    case AdditionalTiendanubeMeLiAccount = 22;
    case CustomsImport = 24;
    case FiveExtraSalesPoints = 32;
    case TwoExtraSalesPoints = 33;
    case OneExtraSalesPoint = 34;
    case OneExtraWarehouse = 38;
    case TwoExtraWarehouses = 39;
    case OneExtraCUIT = 29;
}
