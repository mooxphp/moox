<?php

return [
    'bt160' => [
        'material_designation' => 'Werkstoffbezeichnung',
        'net_weight' => 'Gewicht je Einheit',
        'gross_weight' => 'Gesamtgewicht',
        'material_test_certificate' => 'Materialprüfzeugnis',
    ],
    // PHP date format for dates inside customer-readable notes (stored dates are Y-m-d).
    'date_format' => 'd.m.Y',
    'decimal_separator' => ',',
    // BT-11 project name when the document names none (CII requires one).
    'project_name' => 'Projektreferenz',
    'notes' => [
        'purchase_order' => 'Bestell-Nr.',
        'purchase_orders' => 'Bestellungen',
        'order_date' => 'Bestelldatum',
        'despatch_advice' => 'Lieferschein',
        'consignee' => 'Warenempfänger',
        'legal_registration' => 'Handelsregisternummer',
    ],
];
