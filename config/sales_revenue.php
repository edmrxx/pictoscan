<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sales Revenue option lists
    |--------------------------------------------------------------------------
    |
    | DEMO VALUES. Change them to match the client. The form, the list
    | filters and the validation all read these lists.
    |
    */

    'order_statuses' => ['Completed', 'Pending', 'Cancelled'],

    'default_order_status' => 'Completed',

    'payment_methods' => ['Cash', 'GCash', 'Bank Transfer', 'Card'],

    'default_payment_method' => 'Cash',

    /*
    | VAT rate (whole percent) => the text saved in sales_revenues.vat_type
    | and shown in the "Will be recorded as" badge.
    */
    'vat_rates' => [
        12 => 'Vatable Sales',
    ],

    'default_vat_rate' => 12,

    /*
    | Rows per page in the Sales Revenue list.
    */
    'per_page' => 25,

];
