<?php

namespace App\Http\Services;

use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mssql\BudgetRepository;
use App\Traits\fileManagementTrait;
use App\Traits\PreviewPDFTrait;
use setasign\Fpdi\Tcpdf\Fpdi;

class ExportPdfService
{
    use PreviewPDFTrait;
    use fileManagementTrait;

    protected $pdf;
    protected int $budgetHeight;
    protected int $personalizedBudgetHeight;
    protected int $conceptWidth;
    protected int $descriptionWidth;
    protected int $tableHeight;

    public function __construct(){
        $this->budgetHeight = config('previewpdf.budget.itemsHeight');
        $this->personalizedBudgetHeight = config('previewpdf.budget.personalizedItemsHeight');
        $this->conceptWidth = config('previewpdf.budget.conceptWidth');
        $this->descriptionWidth = config('previewpdf.budget.descriptionWidth');
        $this->pdf  = new Fpdi();

        $this->pdf->setAutoPageBreak(true, 0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->SetMargins(5, 8, 8);
        $this->pdf->SetHeaderMargin(0);
        $this->pdf->SetFooterMargin(0);
    }

    public function preview($id, $type = null){
        match ($type) {
            'remittance' => $this->remittancesHtml($id),
            'budget' => $this->budgetHtml($id),
            default => $this->budgetHtml($id),
        };

        return $this->pdf->Output('', 'S');
    }

    private function budgetHtml($id = null, $body = []){
        $budgetPreview = new BudgetPdfService;

        $data = $id ? $budgetPreview->makeBudget($id) : $budgetPreview->makeBudgetBody($body);

        $personalized = isset($data['personalized']) ? $data['personalized'] : false;

        $ivaCondition = null;
        if (isset($data['header']['person']) && array_key_exists('ivaCondition', $data['header']['person'])) {
            $ivaCondition = $data['header']['person']['ivaCondition'];
        }
        $header = $budgetPreview->htmlHeader($data['header']);
        $footer = $budgetPreview->htmlFooter($data['footer'], $personalized, $ivaCondition);

        $budgets = $this->arrayChunky($data['budgets'], ($personalized ? $this->personalizedBudgetHeight : $this->budgetHeight), $this->conceptWidth, $this->descriptionWidth);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];

        $last = 0;
        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');

            $html = $budgetPreview->htmlTitle($personalized);
            $html .= $header;

            if ($budget == end($budgets))$budget['noTable'] = 1;
            $html .= $budgetPreview->htmlItems($budget, $personalized, $ivaCondition);
            array_pop($budgets);

            if(!$budgets) $last = 1;
            if($personalized) $this->personalizedPreview($last, $data['template']);

            if($last){
                $html .= $budgetPreview->lastTable($this->tableHeight).'</tbody></table>';
                $html .= $footer;
            } else {
                $html .= '</tbody></table>';
            }

            $html = preg_replace("/[\r\n|\n|\r]+/", '', $html);
            $this->pdf->writeHTML($html);
        }
    }


    public function bodyPreview($request, $type = null) {
        match ($type) {
            default => $this->budgetHtml(null,$request),
        };

        return $this->pdf->Output('', 'S');
    }


    public function remittancesHtml($id) {
        $remittancePreview = new RemittancesPdfService;
        $data = $remittancePreview->makeRemittance($id);

        $header = $remittancePreview->htmlHeader($data['header']);
        $footer = $remittancePreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight, 382, 110);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];

        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
            $html = $remittancePreview->htmlTitle();

            $html .= $header;

            if ($budget == end($budgets))$budget['noTable'] = 1;
            $html .= $remittancePreview->htmlItems($budget);
            array_pop($budgets);

            if(!$budgets){
                $html .= $remittancePreview->lastTable($this->tableHeight).'</tbody></table>';
                $html .= $footer;
            } else {
                $html .= '</tbody></table>';
            }

            $html = preg_replace("/[\r\n|\n|\r]+/", '', $html);
            $this->pdf->writeHTML($html);
        }
    }

    /*
     * Funcion que genera el nombre del presupuesto
     * @param mixed $budget Puede ser un ID (int/string) o un array.
     * @return string
     */
    public function fileName($budget): string
    {
        $fileName = '';
        $prefix = '_' . config('budget.prefix.' . JWTAuth::country()) . '-';

        if(is_array($budget)) {
            $fileName = $this->sanitizeFileName($budget['header']['person']['businessName'])
            . $prefix
            . $budget['header']['budget']['Nº']
            . '.pdf';
        } else {
            $budgetDb = (new BudgetRepository)->getBudget($budget);
            $fileName = $this->sanitizeFileName($budgetDb->person->RazonSocial) . $prefix . $budgetDb->Numero . '.pdf';
        }

        return $fileName;
    }

    private function personalizedPreview($last = 0, $templateNombre){

        $tempFile = $this->getFileBudgetTemplatePersonalized($last, $templateNombre, JWTAuth::country());

        $this->pdf->setSourceFile($tempFile);
        $tplId = $this->pdf->importPage(1);

        $widthA4 = 210;
        $heightA4 = 297;

        // Usar la plantilla con tamaño A4
        $this->pdf->useTemplate($tplId, 0, 0, $widthA4, $heightA4);

        unlink($tempFile); //Elimina el archivo temporal
    }

}
