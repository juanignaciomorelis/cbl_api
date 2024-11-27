<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receiptName }}</title>
    @php
        $border = $theme === 'minimal' ? '2px solid #D9D9D9' : 'none';
        $bgColor = $theme === 'minimal' ? 'white' : '#D9D9D9';
    @endphp
    <style>
        * {
            box-sizing: border-box;
            margin: 35px 25px;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            font-size: 14px;
        }

        .header {
            padding: 0;
            margin: 0;
            @if (!$personalized)  background-color: {{ config('receipt.pdf.template.' . $theme) }};@endif
        }

        .content {
            margin: 0;
            background-color: #fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        th, td {
            padding: 0;
            margin: 0;
            text-align: left;
        }

        tr {
            padding: 0;
            margin: 0;
        }

        h1 {
            margin: 0;
        }

        p {
            margin: 0;
        }

        .border {
            @if (!$personalized)  border: {{ $border }};@endif
        }

        .middleBorder {
            @if (!$personalized)
                border-left: {{ $border }};
                border-right: {{ $border }};
           @endif
        }

        .headerTable {
            padding: 0 5px 0 10px;
            @if (!$personalized)  background-color: {{ config('receipt.pdf.template.' . $theme) }};@endif
        }

        .topHeaderTable, .infoTable, .headerTableRow {
            padding: 2px 5px 10px 10px;
        }

        .infoTable {
            @if (!$personalized)  background-color: {{ $bgColor }};@endif
        }

        .infoTableData {
            padding: 0;
            margin: 0;
            height: 15px;
        }

        .headerTableRow {
            margin: 0;
            padding: 0;
        }

        .itemsTableHeader {
            background-color: #828282;
            color: #fff;
            text-align: center;
            font-weight: 400;
            font-size: 12px;
        }

        .itemsTableData {
            font-size: 12px;
            @if (!$personalized)  border-left: 1px solid #D9D9D9;@endif

        }

        .last {
            @if (!$personalized)  border-right: 1px solid #D9D9D9;@endif
        }

        .lastItemBorder {
            @if (!$personalized)  border-bottom: 1px solid #D9D9D9;@endif
        }

        footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            margin: 0;
            text-align: center;
            height: 270px;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #F2F2F2;
            @if (!$personalized)  background-color: #D9D9D9;@endif
        }

        .no-spacing {
            margin: 0;
            padding: 0;
        }

        .footer-content {
            height: 45%;
            vertical-align: top;
        }

        .footer-left,
        .footer-right {
            padding: 10px;
            vertical-align: top;
        }

        .footer-left {
            width: 60%;
            font-size: 12px;
        }

        .footer-left p,
        .receipt-number,
        .footer-total p {
            margin: 0;
            padding: 0;
        }

        .footer-left-small {
            font-size: 9px;
        }


        .footer-right {
            text-align: right;
            width: 40%;
        }

        .footer-vat,
        .footer-vat-info,
        .footer-page-info,
        .footer-total {
            vertical-align: bottom;
        }

        .footer-vat {
            text-align: center;
            width: 80px;
            height: 80px;
            padding-bottom: 10px;
            padding-left: 10px;
        }

        .footer-vat-info {
            font-size: 10px;
            width: 25%;
            padding-bottom: 10px;
            padding-left: 10px;
        }

        .footer-page-info {
            text-align: center;
            font-size: 10px;
            padding-bottom: 10px;
        }

        .footer-total {
            padding-right: 10px;
            width: 40%;
            text-align: right;
            padding-bottom: 10px;
        }

        .footer-logo {
            text-align: center;
            background-color: white;
            padding-top: 10px;
        }

        .footer-logo img {
            width: 65px;
            height: 15px;
            margin: 0;
            padding: 0;
        }

        .total {
            text-align: right;
        }

        .receipt-title {
            font-size: 16px;
        }

        .receipt-number {
            font-size: 20px;
        }

        .receipt-date,
        .receipt-expiration-date,
        .receipt-number,
        .receipt-title,
        .receipt-document-type,
        .receipt-activity,
        .smallFont {
            text-align: right;
        }

        .receipt-date {
            font-size: 16px;
        }

        @if (!$personalized)
            .codeCell {
            padding: 15px 0 15px 0;
            background-color: #BFBFBF;
            color: #fff;
        }

        @else
            .codeCell {
            padding: 5px 0;
            color: #fff;
        }
        @endif
    </style>
</head>
<body>
<body>
@include('receipt.partials.header')
@include('receipt.partials.items')
@include('receipt.partials.footer')
</body>
</body>
</html>
