<?php
namespace App\Traits;

trait PreviewPDFTrait{
    
    /**
    * Splits an array of budgets into chunks based on the height of the items.
    *
    * @param array $budgets Array of budgets to process.
    * @param int $itemHeight Maximum allowed height for each chunk.
    * @return array Array with the new budgets divided into chunks and the table height.
    */
    private function arrayChunky($budgets, $itemHeight) : array {
        $newBudget=[];
        $budgetHeight = 0;
        $tableHeight = 0;
        $count = count($budgets);
        $b = 0;
        
        for ($i=0; $i < $count; $i++){
            if (isset($budgets[$i]['code'])) $budgetCode = $this->calculateTextHeight($budgets[$i]['code'],80,8);
            else $budgetCode = 0;

            $budgetDescription = $this->calculateTextHeight($budgets[$i]['description'],185,8);
            
            $budgetHeight = ($budgetCode > $budgetDescription) ? $budgetCode : $budgetDescription;
            
            $tableHeight += ($budgetHeight + 20);
            
            if($tableHeight > $itemHeight){
                if(($count-1) != $i) $tableHeight = 0;
                $newBudget[$b + 1][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => $budgetHeight];
                $b++;
            } else {
                $newBudget[$b][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => $budgetHeight];
            }
        }

        return [$newBudget, $tableHeight];
    }


    /**
     * Calculates the height of the text based on its width and font size.
     *
     * @param string $text The text to calculate the height for.
     * @param int $width The width available for the text.
     * @param int $fontSize The font size of the text.
     * @return int The calculated height of the text.
     */
    private function calculateTextHeight($text, $width, $fontSize) : float|int{
        $avergateCharWhitd = $fontSize * 0.55;
        $textWhitd = strlen($text) * $avergateCharWhitd;
        $lines = ceil($textWhitd / $width);

        return $lines * ($fontSize + 2);
    }
}