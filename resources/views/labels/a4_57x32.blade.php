<!DOCTYPE html>
<html>
<head>
    <title>Barcode PDF</title>
    <style>
        *{
            box-sizing: border-box;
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
            width: 162pt;
            height: 91pt;
            display: table;
            padding: 0;
            overflow: hidden;
            background-color: white;
            border: 1px solid #ECECEC;
        }
        .table{
            margin-left: 30pt;
            padding-top: 50pt;
        }
        td{
            width: 162pt;
            height: 91pt;
            margin: 5pt;
            padding: 0pt 50pt 30pt 50pt;
        }
        .barcodeimage{
            width: 95%;
            height: 6.5rem;
            object-fit: cover;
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
            font-weight: bold;
            font-size: 1.1rem;
            text-align: center;
            margin-bottom: 0.3rem;
            color: #131313;
            white-space: nowrap;
            overflow: hidden;
        }
        .sku{
            font-family: 'Work Sans';
            font-size: 1rem;
            text-align: center;
            margin-bottom: 0.3rem;
            color: #666666;
            white-space: nowrap;
            overflow: hidden;
        }
        .price{
            font-family: 'Work Sans';
            font-size: 1.5rem;
            text-align: center;
            margin-bottom: 0.5rem;
            color: #131313;
            white-space: nowrap;
            overflow: hidden;
        }
        .bottomText{
            font-family: 'Work Sans';
            font-size: 1rem;
            text-align: center;
            color: #131313;
            white-space: nowrap;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <table class="table">
        <tbody>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="container">
                        <div class="centered-content">
                            <p class="title">LOREM IPSUM DOLOR SIT AMET CONSEC</p>
                            <p class="sku">FCB 0001-00000004</p>
                            <p class="price">$ 0000,00</p>
                            <img class="barcodeimage" src="data:image/png;base64,{{ $barcodeImage }}" alt="Barcode">
                            <p class="bottomText">{{ $barcodeTxt }}</p>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
   </table>
</body>
</html>