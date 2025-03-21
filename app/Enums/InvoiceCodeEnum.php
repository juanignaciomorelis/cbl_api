<?php

namespace App\Enums;

enum InvoiceCodeEnum: string
{
    use EnumValuesTrait;

    case FCA = '001';
    case NDA = '002';
    case NCA = '003';
    case RECIBOS_A = '004';
    case NOTAS_DE_VENTA_AL_CONTADO_A = '005';
    case FCB = '006';
    case NDB = '007';
    case NCB = '008';
    case RECIBOS_B = '009';
    case NOTAS_DE_VENTA_AL_CONTADO_B = '010';
    case FCC = '011';
    case NDC = '012';
    case NCC = '013';
    case RECIBOS_C = '015';
    case NOTAS_DE_VENTA_AL_CONTADO_C = '016';
    case LIQUIDACION_DE_SERVICIOS_PUBLICOS_CLASE_A = '017';
    case LIQUIDACION_DE_SERVICIOS_PUBLICOS_CLASE_B = '018';
    case FACTURAS_DE_EXPORTACION = '019';
    case NOTAS_DE_DEBITO_POR_OPERACIONES_CON_EL_EXTERIOR = '020';
    case NOTAS_DE_CREDITO_POR_OPERACIONES_CON_EL_EXTERIOR = '021';
    case FACTURAS_PERMISO_EXPORTACION_SIMPLIFICADO = '022';
    case COMPROBANTES_A_DE_COMPRA_PRIMARIA_PESQUERO = '023';
    case COMPROBANTES_A_DE_CONSIGNACION_PESQUERO = '024';
    case COMPROBANTES_B_DE_COMPRA_PRIMARIA_PESQUERO = '025';
    case COMPROBANTES_B_DE_CONSIGNACION_PESQUERO = '026';
    case LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_A = '027';
    case LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_B = '028';
    case LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_C = '029';
    case COMPROBANTES_DE_COMPRA_DE_BIENES_USADOS = '030';
    case MANDATO_CONSIGNACION = '031';
    case COMPROBANTES_PARA_RECICLAR_MATERIALES = '032';
    case LIQUIDACION_PRIMARIA_DE_GRANOS = '033';
    case COMPROBANTES_A_RG_1415 = '034';
    case COMPROBANTES_B_RG_1415 = '035';
    case COMPROBANTES_C_RG_1415 = '036';
    case NOTAS_DE_DEBITO_RG_1415 = '037';
    case NOTAS_DE_CREDITO_RG_1415 = '038';
    case OTROS_COMPROBANTES_A_RG_1415 = '039';
    case OTROS_COMPROBANTES_B_RG_1415 = '040';
    case OTROS_COMPROBANTES_C_RG_1415 = '041';
    case NOTA_DE_CREDITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_B = '043';
    case NOTA_DE_CREDITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_C = '044';
    case NOTA_DE_DEBITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_A = '045';
    case NOTA_DE_DEBITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_B = '046';
    case NOTA_DE_DEBITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_C = '047';
    case NOTA_DE_CREDITO_LIQUIDACION_UNICA_COMERCIAL_IMPOSITIVA_A = '048';
    case COMPROBANTES_DE_COMPRA_DE_BIENES_NO_REGISTRABLES = '049';
    case RECIBO_FACTURA_A = '050';
    case FCM = '051';
    case NDM = '052';
    case NCM = '053';
    case RECIBOS_M = '054';
    case NOTAS_DE_VENTA_AL_CONTADO_M = '055';
    case COMPROBANTES_M_RG_1415 = '056';
    case OTROS_COMPROBANTES_M_RG_1415 = '057';
    case CUENTAS_DE_VENTA_Y_LIQUIDO_PRODUCTO_M = '058';
    case LIQUIDACIONES_M = '059';
    case CUENTAS_DE_VENTA_Y_LIQUIDO_PRODUCTO_A = '060';
    case CUENTAS_DE_VENTA_Y_LIQUIDO_PRODUCTO_B = '061';
    case LIQUIDACIONES_A = '063';
    case LIQUIDACIONES_B = '064';
    case DESPACHO_DE_IMPORTACION = '066';
    case LIQUIDACION_C = '068';
    case RECIBOS_FACTURA_DE_CREDITO = '070';
    case INFORME_DIARIO_DE_CIERRE = '080';
    case TIQUE_FACTURA_A = '081';
    case TIQUE_FACTURA_B = '082';
    case TIQUE = '083';
    case REMITO_ELECTRONICO = '088';
    case RESUMEN_DE_DATOS = '089';
    case OTROS_COMPROBANTES_NOTAS_DE_CREDITO = '090';
    case REMITOS_R = '091';
    case OTROS_COMPROBANTES_NO_RG_1415 = '099';
    case TIQUE_NOTA_DE_CREDITO = '110';
    case TIQUE_FACTURA_C = '111';
    case TIQUE_NOTA_DE_CREDITO_A = '112';
    case TIQUE_NOTA_DE_CREDITO_B = '113';
    case TIQUE_NOTA_DE_CREDITO_C = '114';
    case TIQUE_NOTA_DE_DEBITO_A = '115';
    case TIQUE_NOTA_DE_DEBITO_B = '116';
    case TIQUE_NOTA_DE_DEBITO_C = '117';
    case TIQUE_FACTURA_M = '118';
    case TIQUE_NOTA_DE_CREDITO_M = '119';
    case TIQUE_NOTA_DE_DEBITO_M = '120';
    case FCA_E = '201';
    case NDA_E = '202';
    case NCA_E = '203';
    case FCB_E = '206';
    case NDB_E = '207';
    case NCB_E = '208';
    case FCC_E = '211';
    case NDC_E = '212';
    case NCC_E = '213';
    case LIQUIDACION_SECUNDARIA_DE_GRANOS = '331';
    case CERTIFICACION_ELECTRONICA_GRANOS = '332';
    case REMITO_ELECTRONICO_CARNICO = '995';

    public static function getCode(string $type, bool $isMyPyme): ?string
    {
        $code = match ($type) {
            'FCA' => match ($isMyPyme) {
                true => self::FCA_E,
                false => self::FCA,
            },
            'NDA' => match ($isMyPyme) {
                true => self::NDA_E,
                false => self::NDA,
            },
            'NCA' => match ($isMyPyme) {
                true => self::NCA_E,
                false => self::NCA,
            },
            'FCB' => match ($isMyPyme) {
                true => self::FCB_E,
                false => self::FCB,
            },
            'NDB' => match ($isMyPyme) {
                true => self::NDB_E,
                false => self::NDB,
            },
            'NCB' => match ($isMyPyme) {
                true => self::NCB_E,
                false => self::NCB,
            },
            'FCC' => match ($isMyPyme) {
                true => self::FCC_E,
                false => self::FCC,
            },
            'NDC' => match ($isMyPyme) {
                true => self::NDC_E,
                false => self::NDC,
            },
            'NCC' => match ($isMyPyme) {
                true => self::NCC_E,
                false => self::NCC,
            },
            'FCM' => self::FCM,
            'NDM' => self::NDM,
            'NCM' => self::NCM,
            default => null,
        };

        return $code?->value;
    }
}
