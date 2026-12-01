<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSalesRevenueRequest;
use App\Http\Requests\UpdateSalesRevenueRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\InvoiceScan;
use App\Models\SalesRevenue;
use App\Services\InvoiceScan\InvoiceExtractionService;
use App\Services\VatCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class SalesRevenueController extends Controller
{
    /**
     * Sort keys that the list accepts => database column.
     */
    private const SORTS = [
        'date' => 'entry_date',
        'invoice_no' => 'invoice_no',
        'customer' => 'customer',
        'description' => 'description',
        'payment_method' => 'payment_method',
        'order_status' => 'order_status',
        'amount' => 'amount_after_discount',
        'vat' => 'total_vat',
        'net' => 'net_of_vat',
    ];

    public function __construct(private readonly VatCalculator $vat) {}

    /**
     * Sales Revenue list of one branch.
     */
    public function index(Request $request, Branch $branch): Response
    {
        $filters = $this->filters($request);

        $query = $branch->salesRevenues()->with('customer:id,name');

        if ($filters['search'] !== '') {
            $term = '%'.addcslashes($filters['search'], '%_\\').'%';

            // One group, so the OR never leaves this branch or the filters.
            $query->where(function ($q) use ($term) {
                $q->where('invoice_no', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term));
            });
        }

        // Plain range (no function on the column), so the (branch_id, entry_date) index is used.
        if ($filters['date_from'] !== '') {
            $query->where('entry_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->where('entry_date', '<', Carbon::parse($filters['date_to'])->addDay()->toDateString());
        }

        if ($filters['status'] !== '') {
            $query->where('order_status', $filters['status']);
        }

        $column = self::SORTS[$filters['sort']];

        if ($column === 'customer') {
            $query->orderBy(
                Customer::select('name')->whereColumn('customers.id', 'sales_revenues.customer_id'),
                $filters['direction'],
            );
        } else {
            $query->orderBy($column, $filters['direction']);
        }

        $records = $query
            ->orderBy('id', $filters['direction'])
            ->paginate(config('sales_revenue.per_page', 25))
            ->withQueryString()
            ->through(fn (SalesRevenue $record) => [
                'id' => $record->id,
                'entry_date' => $record->entry_date->format('Y-m-d'),
                'invoice_no' => $record->invoice_no,
                'customer' => $record->customer?->name,
                'description' => $record->description,
                'payment_method' => $record->payment_method,
                'order_status' => $record->order_status,
                'amount_after_discount' => $record->amount_after_discount,
                'total_vat' => $record->total_vat,
                'net_of_vat' => $record->net_of_vat,
            ]);

        return Inertia::render('SalesRevenue/Index', [
            'branch' => $branch->load('businessAccount')->toContext(),
            'records' => $records,
            'filters' => $filters,
            'orderStatuses' => config('sales_revenue.order_statuses'),
        ]);
    }

    public function create(Branch $branch): Response
    {
        $defaultCustomer = Customer::query()->where('is_system', true)->orderBy('id')->first();

        return Inertia::render('SalesRevenue/Form', [
            ...$this->formProps($branch),
            'record' => null,
            'scan' => null,
            'scanFeature' => [
                'enabled' => InvoiceExtractionService::available(),
                'max_upload_mb' => (int) round(config('invoice_scan.max_upload_kb') / 1024),
            ],
            'defaults' => [
                'customer_id' => $defaultCustomer?->id,
                'entry_date' => Carbon::now(config('app.timezone'))->toDateString(),
                'order_status' => config('sales_revenue.default_order_status'),
                'payment_method' => config('sales_revenue.default_payment_method'),
                'description' => '',
                'invoice_no' => '',
                'gross_amount' => '0.00',
                'discount' => '0.00',
                'vat_rate' => (int) config('sales_revenue.default_vat_rate'),
            ],
        ]);
    }

    public function store(StoreSalesRevenueRequest $request, Branch $branch): RedirectResponse
    {
        $data = $request->validated();
        $scanId = $data['invoice_scan_id'] ?? null;

        $record = new SalesRevenue;
        $this->fillRecord($record, $data);
        $record->branch()->associate($branch);
        $record->forceFill([
            'invoice_scan_id' => $scanId,
            'entry_source' => $scanId ? 'scan' : 'manual',
            'created_by' => $request->user()->id,
        ]);
        $record->save();

        return redirect()
            ->route('branches.sales-revenue.index', $branch)
            ->with('success', 'Sales revenue added');
    }

    public function show(Branch $branch, SalesRevenue $salesRevenue): Response
    {
        $salesRevenue->load(['customer', 'creator:id,name', 'updater:id,name', 'scan']);

        return Inertia::render('SalesRevenue/Show', [
            'branch' => $branch->load('businessAccount')->toContext(),
            'scan' => $this->scanProps($salesRevenue->scan),
            'record' => [
                ...$this->present($salesRevenue),
                'customer' => $salesRevenue->customer?->toOption(),
                'created_by' => $salesRevenue->creator?->name,
                'updated_by' => $salesRevenue->updater?->name,
                'created_at' => $salesRevenue->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
                'updated_at' => $salesRevenue->updated_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
            ],
        ]);
    }

    public function edit(Branch $branch, SalesRevenue $salesRevenue): Response
    {
        return Inertia::render('SalesRevenue/Form', [
            ...$this->formProps($branch),
            'record' => ['id' => $salesRevenue->id],
            'scan' => $this->scanProps($salesRevenue->scan),
            'scanFeature' => ['enabled' => false, 'max_upload_mb' => 0],
            'defaults' => $this->present($salesRevenue),
        ]);
    }

    public function update(UpdateSalesRevenueRequest $request, Branch $branch, SalesRevenue $salesRevenue): RedirectResponse
    {
        $this->fillRecord($salesRevenue, $request->validated());
        $salesRevenue->updated_by = $request->user()->id;
        $salesRevenue->save();

        return redirect()
            ->route('branches.sales-revenue.index', $branch)
            ->with('success', 'Sales revenue updated');
    }

    public function destroy(Branch $branch, SalesRevenue $salesRevenue): RedirectResponse
    {
        $salesRevenue->delete();

        return redirect()
            ->back(fallback: route('branches.sales-revenue.index', $branch))
            ->with('success', 'Sales revenue deleted');
    }

    /**
     * Copy the typed fields and let the SERVER compute the VAT values.
     * Computed values sent by the browser are never used.
     *
     * @param  array<string, mixed>  $data  validated input
     */
    private function fillRecord(SalesRevenue $record, array $data): void
    {
        $rate = (int) $data['vat_rate'];
        $computed = $this->vat->calculate($data['gross_amount'], $data['discount'], $rate);

        unset($data['invoice_scan_id']);

        $record->fill([...$data, 'vat_rate' => $rate]);
        $record->forceFill([
            'amount_after_discount' => $computed['amount_after_discount'],
            'total_vat' => $computed['total_vat'],
            'net_of_vat' => $computed['net_of_vat'],
            'vat_type' => config('sales_revenue.vat_rates')[$rate],
        ]);
    }

    /**
     * Field values for the form and the View page.
     *
     * @return array<string, mixed>
     */
    private function present(SalesRevenue $record): array
    {
        return [
            'customer_id' => (int) $record->customer_id,
            'entry_date' => $record->entry_date->format('Y-m-d'),
            'order_status' => $record->order_status,
            'payment_method' => $record->payment_method,
            'description' => $record->description,
            'invoice_no' => $record->invoice_no,
            'gross_amount' => $record->gross_amount,
            'discount' => $record->discount,
            'vat_rate' => (int) $record->vat_rate,
            'vat_type' => $record->vat_type,
            'amount_after_discount' => $record->amount_after_discount,
            'total_vat' => $record->total_vat,
            'net_of_vat' => $record->net_of_vat,
            'entry_source' => $record->entry_source,
        ];
    }

    /**
     * The invoice photo panel (View and Edit pages).
     *
     * @return array{image_url: string, mime: string, original_name: string}|null
     */
    private function scanProps(?InvoiceScan $scan): ?array
    {
        if (! $scan) {
            return null;
        }

        return [
            'image_url' => route('invoice-scans.image', $scan),
            'mime' => $scan->mime,
            'original_name' => $scan->original_name,
        ];
    }

    /**
     * Props that the Add and Edit form both need.
     *
     * @return array<string, mixed>
     */
    private function formProps(Branch $branch): array
    {
        return [
            'branch' => $branch->load('businessAccount')->toContext(),
            'customers' => Customer::query()
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get(['id', 'name', 'tin', 'address'])
                ->map->toOption()
                ->values(),
            'options' => self::options(),
        ];
    }

    /**
     * Option lists from config/sales_revenue.php, in a shape that Vue can
     * use directly (numbers stay numbers).
     *
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'order_statuses' => array_values(config('sales_revenue.order_statuses')),
            'payment_methods' => array_values(config('sales_revenue.payment_methods')),
            'vat_rates' => collect(config('sales_revenue.vat_rates'))
                ->map(fn (string $type, int|string $rate) => [
                    'value' => (int) $rate,
                    'label' => ((int) $rate).'%',
                    'type' => $type,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Read the list filters from the query string. Unknown values are ignored.
     *
     * @return array{search: string, sort: string, direction: string, date_from: string, date_to: string, status: string}
     */
    private function filters(Request $request): array
    {
        $date = function (mixed $value): string {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return '';
            }

            [$y, $m, $d] = array_map('intval', explode('-', $value));

            return checkdate($m, $d, $y) ? $value : '';
        };

        $sort = $request->query('sort');
        $direction = $request->query('direction');
        $status = $request->query('status');
        $search = $request->query('search');

        return [
            'search' => is_string($search) ? mb_substr(trim($search), 0, 100) : '',
            'sort' => is_string($sort) && array_key_exists($sort, self::SORTS) ? $sort : 'date',
            'direction' => in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc',
            'date_from' => $date($request->query('date_from')),
            'date_to' => $date($request->query('date_to')),
            'status' => is_string($status) && in_array($status, config('sales_revenue.order_statuses'), true) ? $status : '',
        ];
    }
}
