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
        $tableHeight = 10;
        $count = count($budgets);
        $b = 0;

        for ($i=0; $i < $count; $i++){
            if (isset($budgets[$i]['code'])) $budgetCode = $this->calculateTextHeight($budgets[$i]['code'],60,8);
            else $budgetCode = 0;

            $budgetDescription = $this->calculateTextHeight($budgets[$i]['description'],188,8);
            
            $budgetHeight = ($budgetCode > $budgetDescription) ? $budgetCode : $budgetDescription;
            
            $tableHeight += ($budgetHeight + 20);
            
            if($tableHeight > $itemHeight){
                if(($count-1) != $i) $tableHeight = $budgetHeight + 10;
                $newBudget[$b + 1][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => ($budgetHeight + 20)];
                $b++;
            } else {
                $newBudget[$b][] = [...$budgets[$i], 'tableHeight' => $tableHeight, 'itemHeight' => ($budgetHeight + 20)];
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
            
            $ultimaPagina = $newBudget[$countNewBudget -1];
            unset($newBudget[$countNewBudget -1]);
            
            //dd($penultimaPaginaRefact, $ultimaPagina);
            
            //$budgetPageMerge = array_merge($penultimaPaginaRefact, $ultimaPagina);
            
            /*
             * Sumamos el itemHeight de todos los elementos de BudgetPageMerge + 20 = 
             * (itemHeight puede ser mas de 10)
             */
            
            $sumaItemHeight = 0;
            
            foreach($ultimaPagina as $item) {
                $sumaItemHeight = ($sumaItemHeight + $item['itemHeight']) + 20;
            }
            
            $totalPaginasMergeadas = (int)round($sumaItemHeight / 345);
            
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
            $count2 = count($ultimaPagina);
            $tableHeight2 = 10;
            $itemHeight2 = 345;  
            $b2 = 0;

            for ($i2=0; $i2 < $count2; $i2++){
                
                $budgetHeight = $ultimaPagina[$i2]['itemHeight'];

                $tableHeight2 += $budgetHeight;

                /*if ($b2 == ($totalPaginasMergeadas - 2) || $b2 == ($totalPaginasMergeadas - 1)) {
                    $itemHeight2 = 250;
                }*/

                /*if($totalPaginasMergeadas >= 3 && $b2 == ($totalPaginasMergeadas - 1)) {
                    $itemHeight2 = 250;
                }*/
                
                // if($b2 >= 1) {
                //     $itemHeight2 = 250;
                // }

                if($tableHeight2 > $itemHeight2){
                    if(($count2 - 1) != $i2) $tableHeight2 = $budgetHeight + 10; //Reinicio de pagina
                    $newBudget2[$b2 + 1][] = [...$ultimaPagina[$i2], 'tableHeight' => $tableHeight2, 'itemHeight' => $budgetHeight, 'esPenultima' => true];
                    $b2++;
                } else {
                    $newBudget2[$b2][] = [...$ultimaPagina[$i2], 'tableHeight' => $tableHeight2, 'itemHeight' => $budgetHeight];
                }
            }

            $cantidadPaginasFinales = count($newBudget2);

            if($cantidadPaginasFinales >= 2) {
                $cantidadItemsArr1 = count($newBudget2[0]);
                $cantidadItemsArr2 = count($newBudget2[1]);
            
                // Inserta 'isPenultimo' en el último item del primer array
                if ($cantidadItemsArr1 > 0) {
                    $newBudget2[0][$cantidadItemsArr1 - 1]['isPenultimo'] = true;
                }
            
                // Inserta 'isUltimo' en el último item del segundo array
                if ($cantidadItemsArr2 > 0) {
                    $newBudget2[1][$cantidadItemsArr2 - 1]['isUltimo'] = true;
                }
            } else {
                $newBudget2[0][$count2 - 1]['isUltimo'] = true;
            }

            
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
            
        } else {
            $cantidadItemsArr1 = count($newBudget[0]);
            $newBudget[0][$cantidadItemsArr1 - 1]['isUltimo'] = true;
            $budgetMege = $newBudget;
        }

        //dd($budgetMege);
        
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