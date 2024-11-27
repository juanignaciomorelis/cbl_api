<table cellpadding="3" class="itemsTable itemsTableBody lastItemBorder">
    <thead class="itemsTableHead">
    <tr class="itemsTableRow">
        <th width="10" class="itemsTableHeader">{{ $personalized ? '' : 'Cantidad' }}</th>
        <th width="30" class="itemsTableHeader">{{ $personalized ? '' : 'Código' }}</th>
        <th width="110" class="itemsTableHeader">{{ $personalized ? '' : 'Descripción' }}</th>
        <th width="44" class="itemsTableHeader">{{ $personalized ? '' : 'Precio unitario' }}</th>
        <th width="25" class="itemsTableHeader">{{ $personalized ? '' : 'IVA' }}</th>
        <th width="25" class="itemsTableHeader">{{ $personalized ? '' : 'Bonif.' }}</th>
        <th width="40" class="itemsTableHeader">{{ $personalized ? '' : 'Importe' }}</th>
    </tr>
    </thead>
    <tbody class="itemsTableBody">
    @foreach ($rows as $item)
        <tr valign="middle" class="itemsTableRow">
            <td valign="middle" height="25" align="center" class="noSpacingItem itemsTableData" style="text-align: center">{{ $item->getQuantity() }}</td>
            <td valign="middle" height="25" class="noSpacingItem itemsTableData" style="padding-left: 5px;">{{ $item->getCode() }}</td>
            <td valign="middle" height="25" class="noSpacingItem itemsTableData" style="padding-left: 5px;">{{ $item->getDescription() }}</td>
            <td valign="middle" height="25" align="right" class="noSpacingItem itemsTableData" style="text-align: right; padding-right: 5px;">{{ number_format(round($item->getUnitPrice(), $decimals), $decimals, ',', '.') }}</td>
            <td valign="middle" height="25" align="right" class="noSpacingItem itemsTableData" style="text-align: center;">{{ $item->getVat() }} % </td>
            <td valign="middle" height="25" align="right" class="noSpacingItem itemsTableData" style="text-align: center;">{{ $item->getDiscount() }} %</td>
            <td valign="middle" height="25" align="right" class="noSpacingItem itemsTableData last" style="text-align: right; padding-right: 5px;">{{ number_format($item->getTotalWithoutVat(), $decimals, ',', '.') }}</td>
        </tr>
    @endforeach
    @php
        $itemCount = count($rows);
        $emptyRows = max(0, $rowsPerPage - $itemCount);
    @endphp

    @for ($i = 0; $i < $emptyRows; $i++)
        <tr>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData"></td>
            <td height="25" class="noSpacing itemsTableData last"></td>
        </tr>
    @endfor
    </tbody>
</table>
