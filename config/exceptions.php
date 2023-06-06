<?php 

return [
    'ENTITY_NOT_FOUND' => 'ENTITY_NOT_FOUND',
    'JSON_NOT_VALID' => 'The JSON send on payload is invalid.',    
    'SKU_DUPLICATED' => 'The SKU is already exists on other concept',
    'CURRENT_RESERVATIONS_COMBO' => "Can't change the quantity of the items if the combo have reservations",
    'PARENT_CONCEPT_ITEM' => 'The concept exist on combo',
    'PRODUCT_ON_COMBO' => "The product was in other combo, it can't be transform in combo",
    'DIFF_CURRENCY_COMBO' => 'The currency of items on combo was different, you need use the same currency for all items on combo',
    'TRANSACTION_RUNNING' => 'There are transactions running',
    'TOO_MANY_TRANSACTIONS' => 'More than one transaction running',
    'PARAMETER_VALUE_NOT_ALLOWED' => "The parameter value it is not allowed to be used on this parameter",
    "INT_PARAMETER_INVALID" => 'The parameter needs to be a number',
    "PARAMETER_OUT_RANGE" => 'The parameter is out of range accepted',
    'HEADING_NOT_FOUND' => "The heading doesn't not exist or the user don't have this heading",
    'CURRENCY_NOT_FOUND' => "The currency doesn't not exist or the user don't have this currency",
    'SUBHEADING_NOT_FOUND' => "The sub heading doesn't not exist or the user don't have this sub heading",
    'INVENTARY_NOT_FOUND' =>  "Some inventary doesn't exist or it is inactive",
    'PURCHASE_PLAN_NOT_FOUND' => "The plan doesn't exist or the user doesn't have this plan",
    'SALE_PLAN_NOT_FOUND' => "The plan doesn't exist or the user doesn't have this plan",
    'MERCHANDISE_PLAN_NOT_FOUND' => "The plan doesn't exist or the user doesn't have this plan",
];