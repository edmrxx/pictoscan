<?php

namespace App\Http\Requests;

use App\Models\SalesRevenue;
use Illuminate\Validation\Rules\Unique;

class UpdateSalesRevenueRequest extends StoreSalesRevenueRequest
{
    /**
     * Same rules as Store. The record itself is ignored in the unique check.
     */
    protected function uniqueInvoiceRule(): Unique
    {
        /** @var SalesRevenue $record */
        $record = $this->route('sales_revenue');

        return parent::uniqueInvoiceRule()->ignore($record->id);
    }
}
