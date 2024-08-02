<?php

namespace App\Http\Services;

use App\Traits\PreviewPDFTrait;
use TCPDF;

class PreviewPDFService
{
    use PreviewPDFTrait;

    protected \TCPDF $pdf;
    protected int $budgetHeight;
    protected int $tableHeight;

    public function __construct()
    {
        $this->budgetHeight = config('previewpdf.budget.itemsHeight');
        $this->pdf  = new TCPDF();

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
            default => $this->remittancesHtml($id),
        };
        
        return $this->pdf->Output('', 'S');
    }

    private function budgetHtml($id = null, $body = []){
        $budgetPreview = new BudgetPreviewService;
        
        $data   = $id ? $budgetPreview->makeBudget($id) : $budgetPreview->makeBudgetBody($body);
        $header = $budgetPreview->htmlHeader($data['header']);
        $footer = $budgetPreview->htmlFooter($data['footer']);

        $budgets = $this->arrayChunky($data['budgets'], $this->budgetHeight);
        $this->tableHeight = $budgets[1];
        unset($budgets[1]);
        $budgets = $budgets[0];
        
        foreach ($budgets as $budget){
            $this->pdf->AddPage('P', 'A4');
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


    public function remittancesHtml($id = null, $body = null,) {
        $remittancePreview = new RemittancesPreviewService;
        
        $data   = $id ? $remittancePreview->makeBudget($id) : $remittancePreview->makeBudgetBody($body);
        
        exit;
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
}
