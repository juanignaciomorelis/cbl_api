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
    private function arrayChunky($budgets, $itemHeight, $conceptWidth, $descriptionWidth) : array {
        $newBudget=[];
        $budgetHeight = 0;
        $tableHeight = 10;
        $count = count($budgets);
        $b = 0;

        for ($i=0; $i < $count; $i++){
            if (isset($budgets[$i]['code'])) $budgetCode = $this->calculateTextHeight($budgets[$i]['code'],$conceptWidth,8);
            else $budgetCode = 0;

            $budgetDescription = $this->calculateTextHeight($budgets[$i]['description'],$descriptionWidth,8);
            
            $budgetHeight = ($budgetCode > $budgetDescription) ? $budgetCode : $budgetDescription;
            
            $tableHeight += ($budgetHeight + 20);
            
            if($tableHeight > $itemHeight || (($count-1) == $i && $tableHeight > 370)){
                if(($count-1) != $i) $tableHeight = $budgetHeight + 10;
                $newBudget[$b + 1][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => ($budgetHeight + 20)];
                $b++;
            } else {
                $newBudget[$b][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => ($budgetHeight + 20)];
            }
        }

        $countNewBudget = count($newBudget);
        
        if ($countNewBudget >= 2) {
            
            $lastPage = $newBudget[$countNewBudget -1];
            unset($newBudget[$countNewBudget -1]);
            
            $itemHeightSum = 0;
            
            foreach($lastPage as $item) {
                $itemHeightSum = ($itemHeightSum + $item['itemHeight']) + 20;
            }
            
            $totalPageMerge = (int)round($itemHeightSum / 345);
            
            $lastPagesBudget = [];
            $countLastPages = count($lastPage);
            $extentTableHeightLastPages = 10;
            $extentItemHeightLastPages = 345;
            $page = 0;

            for ($item=0; $item < $countLastPages; $item++){
                
                $budgetHeight = $lastPage[$item]['itemHeight'];

                $extentTableHeightLastPages += $budgetHeight;
                
                if($extentTableHeightLastPages > $extentItemHeightLastPages){
                    if($countLastPages != $item) $extentTableHeightLastPages = $budgetHeight + 10; //Reinicio de pagina
                    $lastPagesBudget[$page + 1][] = [...$lastPage[$item], 'tableHeight' => $extentTableHeightLastPages, 'itemHeight' => $budgetHeight];
                    $page++;
                } else {
                    $lastPagesBudget[$page][] = [...$lastPage[$item], 'tableHeight' => $extentTableHeightLastPages, 'itemHeight' => $budgetHeight];
                }
            }

            $countFinalPages = count($lastPagesBudget);

            if($countFinalPages >= 2) {
                $lotItems1 = count($lastPagesBudget[0]);
                $lotItems2 = count($lastPagesBudget[1]);
            
                // Inserta 'isBeforeLast' en el último item del primer array
                if ($lotItems1 > 0) {
                    $lastPagesBudget[0][$lotItems1 - 1]['isBeforeLast'] = true;
                }
            
                // Inserta 'isLast' en el último item del segundo array
                if ($lotItems2 > 0) {
                    $lastPagesBudget[1][$lotItems2 - 1]['isLast'] = true;
                }
            } else {
                $lastPagesBudget[0][$countLastPages - 1]['isLast'] = true;
            }

            
            $budgetMerge = array_merge($newBudget, $lastPagesBudget);
            
        } else {
            $lotItems1 = count($newBudget[0]);
            $newBudget[0][$lotItems1 - 1]['isLast'] = true;
            $budgetMerge = $newBudget;
        }

        return [$budgetMerge, $tableHeight];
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
        $avergateCharWidth = $fontSize * 0.55;
        $textWidth = strlen($text) * $avergateCharWidth;
        $lines = ceil($textWidth / $width);

        return $lines * ($fontSize + 2);
    }
}