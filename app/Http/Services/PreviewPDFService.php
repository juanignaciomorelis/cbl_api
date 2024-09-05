<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Traits\PreviewPDFTrait;
use setasign\Fpdi\Tcpdf\Fpdi;
use TCPDF;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Http;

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
        $budgetPreview = new BudgetPreviewService;
        
        $data   = $id ? $budgetPreview->makeBudget($id) : $budgetPreview->makeBudgetBody($body);

        $personalized = !$body ? $data['personalized'] : false;

        // Valida si es personalizado
        if ($personalized) $budgetPreview = new PreviewPersonalizedService;
        
        $header = $budgetPreview->htmlHeader($data['header']);
        $footer = $budgetPreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];
        
        $last = 0;
        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
            
            $html = $budgetPreview->htmlTitle();
            $html .= $header;
            
            if ($budget == end($budgets))$budget['noTable'] = 1;
            $html .= $budgetPreview->htmlItems($budget);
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
        $remittancePreview = new RemittancesPreviewService;
        $data = $remittancePreview->makeRemittance($id);
        
        $header = $remittancePreview->htmlHeader($data['header']);
        $footer = $remittancePreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight);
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

    private function personalizedPreview($last = 0, $templateNombre){

        $fileUrl = $last ? Request::root() . '/fe/Template' . $templateNombre . 'Final.pdf'
                         : Request::root() . '/fe/Template' . $templateNombre . '.pdf';

        $fileUrl = str_replace("-api", "", $fileUrl);
        
        //Crea un archivo temporal para almacenar el PDF ////
        $response = Http::get($fileUrl);
        
        $pdfContent = $response->body();

        $tempFile = tempnam(sys_get_temp_dir(), 'pdf_');
        
        file_put_contents($tempFile, $pdfContent);
        /////////////////////////////////////////////////////

        $this->pdf->setSourceFile($tempFile);
        $tplId = $this->pdf->importPage(1);

        $widthA4 = 210;
        $heightA4 = 297;

        // Usar la plantilla con tamaño A4
        $this->pdf->useTemplate($tplId, 0, 0, $widthA4, $heightA4);
        
        unlink($tempFile); //Elimina el archivo temporal
    }

}
