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
                if(($count-1) != $i) $tableHeight = $budgetHeight + 20;
                $newBudget[$b + 1][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => $budgetHeight];
                $b++;
            } else {
                $newBudget[$b][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => $budgetHeight];
            }
        }

        $countNewBudget = count($newBudget);

        if ($countNewBudget >= 2) {
            
            /*$penultimaPagina = $newBudget[$countNewBudget - 1];
            
            $penultimaPaginaRefact = [];

            foreach($penultimaPagina as $key => $item) {
                //
                if($item['tableHeight'] >= 250) {
                    $penultimaPaginaRefact[] = $item;
                    unset($newBudget[$countNewBudget - 1][$key]);
                }
            }*/
            
            //Refactorizar array
            //dd($penultimaPaginaRefact);
            
            $penultimaPagina = $newBudget[($countNewBudget - 1) -1];
            $ultimaPagina = $newBudget[$countNewBudget -1];
            unset($newBudget[($countNewBudget - 1) -1]);
            unset($newBudget[$countNewBudget -1]);
            
            //dd($penultimaPaginaRefact, $ultimaPagina);
            
            //$budgetPageMerge = array_merge($penultimaPaginaRefact, $ultimaPagina);
            $budgetPageMerge = array_merge($penultimaPagina, $ultimaPagina);
            
            /*
             * Sumamos el itemHeight de todos los elementos de BudgetPageMerge + 20 = 
             * (itemHeight puede ser mas de 10)
             */
            
            $sumaItemHeight = 0;
            
            foreach($budgetPageMerge as $item) {
                $sumaItemHeight = ($sumaItemHeight + $item['itemHeight']) + 20;
            }
            
            $totalPaginasMergeadas = (int)round($sumaItemHeight / 250);
            
            //dd($totalPaginasMergeadas);
            //dd($budgetPageMerge);
            
            //dd($budgetPageMerge);
            //dd($budgetPageMerge);
            
            //$budgetPageMerge = collect($budgetPageMerge);
            //$budgetPageMerge = $budgetPageMerge->sortBy('tableHeight');
            
            //dd($budgetPageMerge->toArray());
            
            //$budgetPageMerge = array_values($budgetPageMerge->toArray()); //Reacomodo los indices
            
            //dd($budgetPageMerge);
            
            //$penultimaPaginaRefact2 = [];
            //$ultimaPaginaRefact = [];
            
            $newBudget2 = [];
            $count2 = count($budgetPageMerge);
            $tableHeight2 = 0;
            $itemHeight2 = 550;
            $b2 = 0;

            for ($i2=0; $i2 < $count2; $i2++){
                
                $budgetHeight = $budgetPageMerge[$i2]['itemHeight'];

                $tableHeight2 += ($budgetHeight + 20);

                /*if ($b2 == ($totalPaginasMergeadas - 2) || $b2 == ($totalPaginasMergeadas - 1)) {
                    $itemHeight2 = 250;
                }*/

                /*if($totalPaginasMergeadas >= 3 && $b2 == ($totalPaginasMergeadas - 1)) {
                    $itemHeight2 = 250;
                }*/
                
                if($totalPaginasMergeadas >= 2 && $b2 == ($totalPaginasMergeadas - 1)) {
                    $itemHeight2 = 250;
                }

                if($tableHeight2 > $itemHeight2){
                    if(($count2 - 1) != $i2) $tableHeight2 = ($budgetHeight + 20); //Reinicio de pagina
                    $newBudget2[$b2 + 1][] = [...$budgetPageMerge[$i2], 'tableHeight' => $tableHeight2, 'itemHeight' => $budgetHeight];
                    $b2++;
                } else {
                    $newBudget2[$b2][] = [...$budgetPageMerge[$i2], 'tableHeight' => $tableHeight2, 'itemHeight' => $budgetHeight];
                }
            }
            dd($totalPaginasMergeadas, $b2 + 1);
            //dd($newBudget2);
            
            $budgetMege = array_merge($newBudget, $newBudget2);
            
            //dd($budgetMege);
            
            /*foreach($budgetPageMerge as $key => $item) {
                //
                if($item['tableHeight'] >= 250) {
                    $ultimaPaginaRefact[] = $item;
                } else {
                    $penultimaPaginaRefact2[] = $item;
                }
            }*/
            
            //dd($penultimaPaginaRefact2, $ultimaPaginaRefact);
            
            /*unset($newBudget[$countNewBudget]); //Borro la ultima pagina
            $newBudget[$countNewBudget] = $penultimaPaginaRefact2; //Agrego penultima pagina refactorizada
            $newBudget[$countNewBudget + 1] = $ultimaPaginaRefact; //Agrego ultima pagina*/
            
        }
        
        return [$budgetMege, $tableHeight];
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