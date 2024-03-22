<!DOCTYPE html>
<html>
<head>
    <title>Barcode PDF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            border-spacing: 0 !important;
        }
        html{
            width: 162pt;
            height: 91pt;
            margin: 0;
            padding: 0;
            font-size: 6pt; /*Cambiar tamano de todas las fuentes*/
        }
        body{
            width: 162pt;
            height: 91pt;
            margin: 0;
            padding: 0;
        }
        .container{
            height: 100%;
            width: 100%;
            display: table;
            padding: 0;
            overflow: hidden;
            background-color: white;
        }
        .barcodeimage{
            width: 140pt;
            height: 6.5rem;
        }
        .centered-content {
            height: 100%;
            display: table-cell;
            text-align: center;
            vertical-align: middle;
        }
        p{
            margin: 0;
            line-height: 1;
        }
        .title{
            font-family: 'Work Sans';
            font-weight: 500;
            font-size: 1.1rem;
            text-align: center;
            color: #131313;
            width: 140pt;
            margin: 0 auto 0.3rem auto;
        }
        .sku{
            font-family: 'Work Sans';
            font-size: 1rem;
            text-align: center;
            color: #666666;
            white-space: nowrap;
            overflow: hidden;
            width: 140pt;
            margin: 0 auto 0.3rem auto;
        }
        .price{
            font-family: 'Work Sans';
            font-weight: bold;
            font-size: 1.5rem;
            text-align: center;
            color: #131313;
            white-space: nowrap;
            overflow: hidden;
            width: 140pt;
            margin: 0 auto 0.5rem auto;
        }
        .bottomText{
            font-family: 'Work Sans';
            font-size: 1rem;
            text-align: center;
            color: #131313;
            white-space: nowrap;
            overflow: hidden;
            width: 140pt;
            margin: 0 auto 0rem auto;
        }
    </style>
</head>
    <body>
        @foreach ($labels as $label)
        <div class="container">
            <div class="centered-content">
                <p class="title">{{ $label['name'] }}</p>
                <p class="sku">{{ $label['code'] }}</p>
                <p class="price">$ {{ $label['price'] }}</p>
                @if(isset($label['barcodeImage'])) 
                    <img class="barcodeimage" src="data:image/png;base64,{{ $label['barcodeImage'] }}" alt="Barcode">
                @endif
                <p class="bottomText">{{ $label['barcode'] }}</p>
            </div>
        </div>
        @endforeach
    </body>
</html>