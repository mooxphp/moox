<?php

return [
    'bt160' => [
        'material_designation' => 'Material designation',
        'net_weight' => 'Weight per unit',
        'gross_weight' => 'Total weight',
        'material_test_certificate' => 'Material test certificate',
    ],
    // PHP date format for dates inside customer-readable notes (stored dates are Y-m-d).
    'date_format' => 'Y-m-d',
    'decimal_separator' => '.',
    // BT-11 project name when the document names none (CII requires one).
    'project_name' => 'Project reference',
    'notes' => [
        'purchase_order' => 'Purchase order',
        'purchase_orders' => 'Purchase orders',
        'order_date' => 'Order date',
        'despatch_advice' => 'Despatch advice',
        'consignee' => 'Consignee',
        'legal_registration' => 'Commercial register number',
    ],
];
