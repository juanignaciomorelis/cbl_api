<?php

    $time_start = microtime(true);
    require 'vendor/autoload.php';
    require 'labels.php';
    
    // reference the Dompdf namespace
    use Dompdf\Dompdf;

    // instantiate and use the dompdf class
    $dompdf = new Dompdf();
    $dompdf->loadHtml($label_html);

    // (Optional) Setup the paper size and orientation
    $dompdf->setPaper([0, 0, 162, 91], 'portrait');

    // Render the HTML as PDF
    $dompdf->render();

    // Output the generated PDF to Browser
    $dompdf->stream();
    $time_end = microtime(true);
    echo $time_end - $time_start;

?>