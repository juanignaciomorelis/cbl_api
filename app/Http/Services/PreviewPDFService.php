<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Traits\PreviewPDFTrait;
use setasign\Fpdi\Tcpdf\Fpdi;
use TCPDF;

class PreviewPDFService
{
    use PreviewPDFTrait;

    protected $pdf;
    protected int $budgetHeight;
    protected int $tableHeight;

    public function __construct()
    {
        $this->budgetHeight = config('previewpdf.budget.itemsHeight');
        $this->pdf  = new Fpdi();

        $this->pdf->setAutoPageBreak(true, 0);
        $this->pdf->SetAuthor('Contabilium');
        $this->pdf->SetTitle('Presupuesto');
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);
        $this->pdf->SetMargins(2, 5, 5);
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
        $budgetPreview = new BudgetPreviewService;
        
        $data   = $id ? $budgetPreview->makeBudget($id) : $budgetPreview->makeBudgetBody($body);
        
        // Valida si es personalizado
        //if ($data['personalized']) $budgetPreview = new PreviewPersonalizedService;
        
        $budgetPreview = new PreviewPersonalizedService;

        $header = $budgetPreview->htmlHeader($data['header']);
        $footer = $budgetPreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];
        
        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
            if($data['personalized']) $this->personalizedPreview();
            
            $html = $budgetPreview->htmlTitle();

            $html .= $header;

            if ($budget == end($budgets))$budget['noTable'] = 1;
            $html .= $budgetPreview->htmlItems($budget);
            array_pop($budgets);
            
            if(!$budgets){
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
        $remittancePreview = new RemittancesPreviewService;
        $data = $remittancePreview->makeRemittance($id);

        // Valida si es personalizado
        //if ($data['personalized']) $remittancePreview = new PreviewPersonalizedService;

        $remittancePreview = new PreviewPersonalizedService(true);
        
        $header = $remittancePreview->htmlHeader($data['header']);
        $footer = $remittancePreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];
        
        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
            //Carga los personalizados
            //if($data['personalized']) $this->personalizedPreview();
            $this->personalizedPreview();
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

    private function personalizedPreview(){
        $filePath = resource_path('pdfPreview/TemplateCBL.pdf');
        if (!file_exists($filePath)) {
            die("Archivo no encontrado: $filePath");
        }
        $this->pdf->setSourceFile($filePath);
        $tplId = $this->pdf->importPage(1);

        $widthA4 = 210;
        $heightA4 = 297;

        // Usar la plantilla con tamaño A4
        $this->pdf->useTemplate($tplId, 0, 0, $widthA4, $heightA4);
    }

}
