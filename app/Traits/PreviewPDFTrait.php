<?php
namespace App\Traits;

trait PreviewPDFTrait{
    
    private function arrayChunky($data, $itemHeight) {
        $budgets=[];
        $budgetHeight = 0;
        $tableHeight = 0;
        $count = count($data['budgets']);
        $b = 0;
        
        for ($i=0; $i < $count; $i++){
            $budgetDescription = $this->calculateTextHeight($data['budgets'][$i]['description'],185,8);
            $budgetCode = $this->calculateTextHeight($data['budgets'][$i]['code'],80,8);
            
            $budgetHeight = ($budgetCode > $budgetDescription) ? $budgetCode : $budgetDescription;
            
            $tableHeight += ($budgetHeight + 20);
            $budgets[$b][] = [...$data['budgets'][$i], 'tableHeight' => $tableHeight];
            
            if($tableHeight > $itemHeight){
                if(($count-1) != $i) $tableHeight = 0;
                $b++;
            }
        }

        return [$budgets, $tableHeight];
    }


    private function calculateTextHeight($text, $width, $fontSize) {
        $avergateCharWhitd = $fontSize * 0.55;
        $textWhitd = strlen($text) * $avergateCharWhitd;
        $lines = ceil($textWhitd / $width);

        return $lines * ($fontSize + 2);
    }
}