<?php

namespace App\Domain\DTO\Ar\Invoice;

use App\Models\Persona;
use App\Repositories\Mssql\PuntosDeVentaRepository;

class InvoiceFileNameGenerator
{
    private const PDF_EXTENSION = '.pdf';
    private const MIPYME_SUFFIX = '_MIPYME-';
    private const SEPARATOR = '_';
    private const FILE_PARTS_SEPARATOR = '-';
    private const SPACE_REPLACEMENT = '_';

    /**
     * Formatos para números
     */
    private const SALE_POINT_FORMAT = '%04d';
    private const NUMBER_FORMAT = '%08d';

    /**
     * @var PuntosDeVentaRepository
     */
    private PuntosDeVentaRepository $salePointRepository;

    /**
     * Constructor
     *
     * @param PuntosDeVentaRepository $salePointRepository Repositorio para obtener información de puntos de venta
     */
    public function __construct(PuntosDeVentaRepository $salePointRepository)
    {
        $this->salePointRepository = $salePointRepository;
    }

    /**
     * Genera el nombre de archivo para un comprobante PDF
     *
     * @param string $type Tipo de comprobante (ej: "A", "B", "C")
     * @param bool $isMiPyME Indica si el comprobante es MiPyME
     * @param int $salesPointId ID del punto de venta
     * @param string $number Número del comprobante
     * @param Persona|null $person Persona asociada al comprobante
     * @param int $userId ID del usuario
     * @param string $country País
     *
     * @return string Nombre del archivo PDF generado
     */
    public function generatePdfFilename(
        string   $type,
        bool     $isMiPyME,
        int      $salesPointId,
        string   $number,
        ?Persona $person,
        int      $userId,
        string   $country
    ): string
    {
        $typePrefix = $this->formatTypePrefix($type, $isMiPyME);

        return $this->buildFilename(
            $typePrefix,
            $salesPointId,
            $number,
            $person,
            $userId,
            $country
        );
    }

    /**
     * Genera el nombre de archivo para un remito
     *
     * @param int $salesPointId ID del punto de venta
     * @param string $number Número del remito
     * @param Persona|null $person Persona asociada al remito
     * @param int $userId ID del usuario
     * @param string $country País
     *
     * @return string Nombre del archivo de remito generado
     */
    public function generateRemittanceFilename(
        int      $salesPointId,
        string   $number,
        ?Persona $person,
        int      $userId,
        string   $country
    ): string
    {
        return $this->buildFilename(
            'R',
            $salesPointId,
            $number,
            $person,
            $userId,
            $country
        );
    }

    /**
     * Genera un nombre de archivo temporal para comprobantes en proceso
     *
     * @param string $prefix Prefijo para el archivo temporal
     * @param string $uniqueId Identificador único
     *
     * @return string Nombre del archivo temporal
     */
    public function generateTemporaryFilename(string $prefix, string $uniqueId): string
    {
        return sprintf(
            '%s_%s%s',
            $prefix,
            $uniqueId,
            self::PDF_EXTENSION
        );
    }

    /**
     * Extrae el número de comprobante desde un nombre de archivo
     *
     * @param string $filename Nombre del archivo
     *
     * @return string|null Número de comprobante o null si no se encuentra
     */
    public function extractNumberFromFilename(string $filename): ?string
    {
        $pattern = '/-(\d{8})' . preg_quote(self::PDF_EXTENSION) . '$/';

        if (preg_match($pattern, $filename, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Construye el nombre del archivo basado en los parámetros proporcionados
     *
     * @param string $typePrefix Prefijo de tipo de comprobante
     * @param int $salesPointId ID del punto de venta
     * @param string $number Número del comprobante
     * @param Persona|null $person Persona asociada
     * @param int $userId ID del usuario
     * @param string $country País
     *
     * @return string Nombre de archivo generado
     */
    private function buildFilename(
        string   $typePrefix,
        int      $salesPointId,
        string   $number,
        ?Persona $person,
        int      $userId,
        string   $country
    ): string
    {
        $companyName = $this->formatCompanyName($person);
        $formattedSalePoint = $this->formatSalePoint($salesPointId, $userId, $country);
        $formattedNumber = $this->formatNumber($number);

        return sprintf(
            '%s%s%s%s%s%s%s',
            $companyName,
            self::SEPARATOR,
            $typePrefix,
            self::FILE_PARTS_SEPARATOR,
            $formattedSalePoint,
            self::FILE_PARTS_SEPARATOR,
            $formattedNumber . self::PDF_EXTENSION
        );
    }

    /**
     * Formatea el nombre de la empresa para el nombre del archivo
     *
     * @param Persona|null $person Persona asociada
     *
     * @return string Nombre de empresa formateado
     */
    private function formatCompanyName(?Persona $person): string
    {
        if (!$person || empty($person->RazonSocial)) {
            return 'Cliente';
        }

        $companyName = trim($person->RazonSocial);
        $companyName = str_replace(' ', self::SPACE_REPLACEMENT, $companyName);

        return $this->sanitizeString($companyName);
    }

    /**
     * Formatea el prefijo de tipo para comprobantes
     *
     * @param string $type Tipo de comprobante
     * @param bool $isMiPyME Indica si es MiPyME
     *
     * @return string Prefijo de tipo formateado
     */
    private function formatTypePrefix(string $type, bool $isMiPyME): string
    {
        return $isMiPyME ? $type . self::MIPYME_SUFFIX : $type;
    }

    /**
     * Formatea el número de punto de venta
     *
     * @param int $salesPointId ID del punto de venta
     * @param int $userId ID del usuario
     * @param string $country País
     *
     * @return string Punto de venta formateado
     */
    private function formatSalePoint(int $salesPointId, int $userId, string $country): string
    {
        $salePointNumber = $this->salePointRepository->getSalePointById($salesPointId, $userId, $country);
        return sprintf(self::SALE_POINT_FORMAT, $salePointNumber);
    }

    /**
     * Formatea el número de comprobante
     *
     * @param string $number Número de comprobante
     *
     * @return string Número formateado
     */
    private function formatNumber(string $number): string
    {
        // Asegurarse de que sea un entero
        $numericValue = (int)preg_replace('/[^0-9]/', '', $number);
        return sprintf(self::NUMBER_FORMAT, $numericValue);
    }

    /**
     * Sanea una cadena para uso seguro en nombres de archivo
     *
     * @param string $string Cadena a sanear
     *
     * @return string Cadena saneada
     */
    private function sanitizeString(string $string): string
    {
        static $invalidChars = ['/', '\\', ':', '*', '?', '"', '<', '>', '|', ';', '='];
        $string = str_replace($invalidChars, '', $string);
        static $unwantedChars = null;
        if ($unwantedChars === null) {
            $unwantedChars = [
                // Acentos
                'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
                'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
                'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
                'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
                'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
                'ý' => 'y', 'ÿ' => 'y',
                'ñ' => 'n',
                'ç' => 'c',
                'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
                'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
                'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
                'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
                'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
                'Ý' => 'Y',
                'Ñ' => 'N',
                'Ç' => 'C',

                // Símbolos y otros caracteres especiales
                '@' => 'at', '#' => 'hash', '$' => 's', '%' => 'percent',
                '&' => 'and', '+' => 'plus', '¡' => '', '¿' => '',
                '(' => '', ')' => '', '[' => '', ']' => '', '{' => '', '}' => '',
                '´' => '', '`' => '', '^' => '', '~' => '', '¨' => '',
                '€' => 'eur', '£' => 'gbp', '¥' => 'yen',
            ];
        }

        $string = str_replace($invalidChars, '', $string);
        $string = strtr($string, $unwantedChars);

        if (preg_match('/[^\x00-\x7F]/', $string) && function_exists('iconv')) {
            $string = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $string);
        }

        $string = preg_replace('/[^\p{L}\p{N}_\-]/u', '', $string);

        return trim($string);
    }
}
