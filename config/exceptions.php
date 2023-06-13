<?php 

return [
    'INTERNAL_CODE_ERROR' => 'INTERNAL_CODE_ERROR',
    'JSON_NOT_VALID' => 'The JSON send on payload is invalid.',    
    'SKU_DUPLICATED' => 'The SKU is already exists on other concept',
    'CURRENT_RESERVATIONS_COMBO' => "Can't change the quantity of the items if the combo have reservations",
    'PARENT_CONCEPT_ITEM' => 'The concept exist on combo',
    'PRODUCT_ON_COMBO' => "The product was in other combo, it can't be transform in combo",
    'DIFF_CURRENCY_COMBO' => 'The currency of items on combo was different, you need use the same currency for all items on combo',
    //Entidades
    'ENTITY_NOT_FOUND' => 'ENTITY_NOT_FOUND',
    'ACCOUNTNAME_ALREADY_REGISTERED' => 'The account number/name is already registered.',
    'ACCOUNTPLAN_ALREADY_ASSOCIATED' => 'The selected ledger account is already associated with another entity.',
    'ENTITY_CURRENCY_DISABLED' => 'Entity currency is disabled or not exist',
    'SALESCONDITION_ASSOCIATED' => 'The Bank/Entity is associated with 1 or more conditions of sale that are blocking deactivation.',
    'ACCOUNTPLAN_NOT_EXIST' => 'There is no account plan configuration for the user',
    'USERBANK_NOT_EXIST' => 'The bank configured for the user does not exist',
    'USERACOOUNTPLAN_NOT_EXIST' => 'The account plan configured for the user does not exist',
    'BANKPARENT_INCORRECT' => 'Banks parent ledger account is incorrect',
    'ASSOCIATED_BANK_CHARGES' => 'The bank cannot be deleted because it has associated bank charge',
    'ASSOCIATED_BANK_DETAILS' => 'Cannot delete bank because it has associated details',
    'ASSOCIATED_BANK_PAYMENT' => 'The bank cannot be deleted, because it has associated payments',
    'ASSOCIATED_BANK_COLLECTIONS' => 'The bank cannot be deleted, because it has associated collections',
    'ASSOCIATED_BANK_AUTOMATIC' => 'The bank cannot be deleted because it is associated with an automatic collection',
    'ASSOCIATED_ACCOUNTING_ENTRIES' => 'It cannot be deleted because it has associated accounting entries',
    'ENTITIES_COUNT_NOT_DELETE' => 'To delete an entity the user must have more than one entity',
    'ACCOUNTPLAN_NOT_ASSOCIATED_USER' => 'The account plan not available for this entity',
    'BANK_SELECTED_NOT_FOUND' => 'The selected bank does not exist',
    
];