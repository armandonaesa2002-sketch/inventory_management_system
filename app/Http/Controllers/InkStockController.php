<?php

namespace App\Http\Controllers;

use App\Models\InkStock;
use App\Models\InkTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Exports\InkStockExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use App\Support\ActivityLogContext;


class InkStockController extends Controller
{
    public function ink_stock(Request $request)
    {
        $user = Auth::user();

        $isMainAdmin = $user->is_protected && $user->role === 'admin';

        // Load all permissions only once.
        $permissions = $isMainAdmin
            ? collect()
            : $user->permissions()->pluck('name')->flip();

        // All permission checks below are now in-memory.
        $permissionNames = [
            'view_ink_stock',
            'manage_ink_stock',
            'export_ink',
            'view_ink_transactions',
            'manage_ink_transactions'
        ];

        $can = collect($permissionNames)->mapWithKeys(
            fn($permission) => [
                $permission => $isMainAdmin || $permissions->has($permission)
            ]
        );

        $canViewInkStocks = $can['view_ink_stock'];
        $canViewInkTransactions = $can['view_ink_transactions'];

        $ink_stock_query = $canViewInkStocks
            ? InkStock::query()
            : null;

        if ($request->filled('inkstock_search')) {
            $search = $request->inkstock_search;
            $ink_stock_query->where(function ($query) use ($search) {

                $query->where('brand', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('color', 'like', "%{$search}%");
            });
        }

        if ($request->filled('ink_status')) {
            if ($request->ink_status == 'critical') {

                $ink_stock_query->whereIn('status', ['Low Stock', 'Out of Stock']);
            } else {
                $ink_stock_query->where('status', $request->ink_status);
            }
        }
        $ink_stock = $canViewInkStocks ? $ink_stock_query->paginate(10, ['*'], 'ink_stock_page')->withQueryString() : null;

        // $ink_transaction = InkTransaction::with('inkstock')->get();
        $ink_transaction_query = $canViewInkTransactions ? InkTransaction::with('inkstock') : null;


        if ($request->filled('inktransaction_search')) {
            $inktransaction_search = $request->inktransaction_search;
            $ink_transaction_query->where(function ($ink_transaction_query) use ($inktransaction_search) {

                $ink_transaction_query->whereHas('inkstock', function ($q) use ($inktransaction_search) {
                    $q->where('brand', 'like', "%{$inktransaction_search}%")
                        ->orWhere('type', 'like', "%{$inktransaction_search}%")
                        ->orWhere('color', 'like', "%{$inktransaction_search}%");
                });
            });
        }
        if ($request->filled('type')) {
            $ink_transaction_query->where('type', $request->type);
        }

        // Latest date first
        if ($ink_transaction_query) {
            $ink_transaction_query->orderBy('created_at', 'desc');
        }

        $ink_transaction = $canViewInkTransactions ? $ink_transaction_query->paginate(10, ['*'], 'transaction_page')->withQueryString() : null;

        $ink_counts = InkStock::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $total_ink = (int) $ink_counts->sum();

        $total_instock = (int) ($ink_counts['In Stock'] ?? 0);
        $total_lowstock = (int) ($ink_counts['Low Stock'] ?? 0);
        $total_outofstock = (int) ($ink_counts['Out of Stock'] ?? 0);

        $data = array_merge(compact(
            'ink_stock',
            'total_ink',
            'total_instock',
            'total_lowstock',
            'total_outofstock',
            'ink_transaction',
            'canViewInkStocks',
            'canViewInkTransactions',
            'can'
        ));

        return view('inventories.ink_stock', compact('data'));
    }
    public function add_ink_page()
    {
        return view('inventories.add_ink');
    }
    public function create_ink(Request $request)
    {
        // dd($request);

        $brand = $request->ink_brand === "other" ? $request->other_brand : $request->ink_brand;
        $type = $request->ink_type === "other" ? $request->ink_type_other : $request->ink_type;
        $color = $request->color === "other" ? $request->color_other : $request->color;
        $ink_check = InkStock::where('brand', $brand)->where('type', $type)->where('color', $color)->exists();
        if ($ink_check) {
            return back()->withInput()->with('duplicate_ink', 'Duplicate Ink Entry');
        }
        if ($request->ink_stock == 0) {
            $status = "Out of Stock";
        } elseif ($request->ink_stock > $request->reorder_level) {
            $status = "In Stock";
        } else {
            $status = "Low Stock";
        }
        // dd($brand, $type, $color, $status, $request->reorder_level);
        $ink_stock = InkStock::create([
            'brand' => $brand,
            'type' => $type,
            'color' => $color,
            'stock' => $request->ink_stock,
            'reorder_level' => $request->reorder_level,
            'status' => $status,
            'in' => $request->ink_stock,
            'out' => 0
        ]);
        return redirect(route('inventory.ink_stock'))->with('success', 'Ink Successfully Added')->withFragment('ink_stock');
    }

    public function add_multipleink()
    {
        return view('inventories.add_multipleink');
    }
    public function create_multipleink(Request $request, ActivityLogContext $activityContext)
    {
        // dd($request->all());
        $validated = $request->validate(
            [
                'groups' => ['required', 'array', 'min:1'],

                'groups.*.brand' => ['required'],
                'groups.*.other_brand' => ['nullable'],
                'groups.*.type' => ['required'],
                'groups.*.other_type' => ['nullable'],
                'groups.*.reorder_level' => ['required', 'integer', 'min:1'],

                'groups.*.colors' => ['nullable', 'array', 'min:1'],
                'groups.*.colors.*.selected' => ['required'],
                'groups.*.colors.*.stock' => ['required', 'integer', 'min:0'],

                'groups.*.custom_colors' => ['nullable', 'array'],
                'groups.*.custom_colors.*.name' => ['required'],
                'groups.*.custom_colors.*.stock' => ['required', 'integer', 'min:0'],
            ]

        );
        foreach ($validated['groups'] as $index => $group) {

            $hasDefaultColors = !empty($group['colors']);
            $hasCustomColors = !empty($group['custom_colors']);

            if (!$hasDefaultColors && !$hasCustomColors) {
                return back()
                    ->withErrors([
                        'color_error' => 'Please select at least one color or add a custom color.'
                    ])
                    ->withInput();
            }
        }
        // dd($validated);

        $seenGroups = [];
        $seenColors = [];
        $duplicates = [];

        foreach ($validated['groups'] as $index => $group) {

            $brand = $group['brand'] === 'other'
                ? $group['other_brand']
                : $group['brand'];

            $type = $group['type'] === 'other'
                ? $group['other_type']
                : $group['type'];


            /*
    |--------------------------------------------------------------------------
    | CHECK DUPLICATE GROUP
    | brand + type only
    |--------------------------------------------------------------------------
    */

            $groupKey = strtolower(trim($brand))
                . '|' . strtolower(trim($type));

            if (isset($seenGroups[$groupKey])) {

                $duplicates[] =
                    "Duplicate Group: {$brand} - {$type}";
            }

            $seenGroups[$groupKey] = true;


            /*
    |--------------------------------------------------------------------------
    | STANDARD COLORS
    |--------------------------------------------------------------------------
    */

            foreach ($group['colors'] ?? [] as $color) {

                $colorName = $color['selected'];

                $colorKey = strtolower(trim($brand))
                    . '|' . strtolower(trim($type))
                    . '|' . strtolower(trim($colorName));


                /*
        |--------------------------------------------------------------------------
        | DUPLICATE COLOR WITHIN SUBMISSION
        |--------------------------------------------------------------------------
        */

                if (isset($seenColors[$colorKey])) {

                    $duplicates[] =
                        "Duplicate Color: {$brand} - {$type} - {$colorName}";
                }

                $seenColors[$colorKey] = true;


                /*
        |--------------------------------------------------------------------------
        | CHECK EXISTING DB
        | brand + type + color
        |--------------------------------------------------------------------------
        */

                $exists = InkStock::where('brand', $brand)
                    ->where('type', $type)
                    ->where('color', $colorName)
                    ->exists();

                if ($exists) {

                    $duplicates[] =
                        "Already Exists: {$brand} - {$type} - {$colorName}";
                }
            }


            /*
    |--------------------------------------------------------------------------
    | CUSTOM / ADDITIONAL COLORS
    |--------------------------------------------------------------------------
    */

            foreach ($group['custom_colors'] ?? [] as $color) {

                $colorName = $color['name'];

                $colorKey = strtolower(trim($brand))
                    . '|' . strtolower(trim($type))
                    . '|' . strtolower(trim($colorName));


                /*
        |--------------------------------------------------------------------------
        | DUPLICATE COLOR WITHIN SUBMISSION
        |--------------------------------------------------------------------------
        */

                if (isset($seenColors[$colorKey])) {

                    $duplicates[] =
                        "Duplicate Color: {$brand} - {$type} - {$colorName}";
                }

                $seenColors[$colorKey] = true;


                /*
        |--------------------------------------------------------------------------
        | CHECK EXISTING DB
        | brand + type + color
        |--------------------------------------------------------------------------
        */

                $exists = InkStock::where('brand', $brand)
                    ->where('type', $type)
                    ->where('color', $colorName)
                    ->exists();

                if ($exists) {

                    $duplicates[] =
                        "Already Exists: {$brand} - {$type} - {$colorName}";
                }
            }
        }


        /*
    |--------------------------------------------------------------------------
    | SHOW ALL DUPLICATES
    |--------------------------------------------------------------------------
    */

        if (!empty($duplicates)) {

            return back()
                ->withErrors([
                    'duplicate_color' => $duplicates,
                ])
                ->withInput();
        }

        // dd($validated);

        $activityContext->start();

        try {

            DB::transaction(function () use ($validated) {

                foreach ($validated['groups'] as $group) {

                    $brand = $group['brand'] === 'other'
                        ? $group['other_brand']
                        : $group['brand'];

                    $type = $group['type'] === 'other'
                        ? $group['other_type']
                        : $group['type'];


                    /*
    |--------------------------------------------------------------------------
    | STANDARD COLORS
    |--------------------------------------------------------------------------
    */

                    foreach ($group['colors'] ?? [] as $color) {

                        $colorName = $color['selected'];
                        $stock = $color['stock'];

                        if ($stock == 0) {
                            $status = "Out of Stock";
                        } elseif ($stock > $group['reorder_level']) {
                            $status = "In Stock";
                        } else {
                            $status = "Low Stock";
                        }

                        InkStock::create([
                            'brand' => $brand,
                            'type' => $type,
                            'color' => $colorName,
                            'stock' => $stock,
                            'reorder_level' => $group['reorder_level'],
                            'status' => $status,
                            'in' => $stock,
                            'out' => 0,
                        ]);
                    }


                    /*
    |--------------------------------------------------------------------------
    | CUSTOM / ADDITIONAL COLORS
    |--------------------------------------------------------------------------
    */

                    foreach ($group['custom_colors'] ?? [] as $color) {

                        $colorName = $color['name'];
                        $stock = $color['stock'];

                        if ($stock == 0) {
                            $status = "Out of Stock";
                        } elseif ($stock > $group['reorder_level']) {
                            $status = "In Stock";
                        } else {
                            $status = "Low Stock";
                        }

                        InkStock::create([
                            'brand' => $brand,
                            'type' => $type,
                            'color' => $colorName,
                            'stock' => $stock,
                            'reorder_level' => $group['reorder_level'],
                            'status' => $status,
                            'in' => $stock,
                            'out' => 0,
                        ]);
                    }
                }
            });
        } finally {
            $activityContext->end();
        }

        return redirect(route('inventory.ink_stock'))
            ->with('success', 'Ink Successfully Added')->withFragment('ink_stock');
    }
    public function edit_ink(InkStock $ink)
    {
        return view('inventories.add_ink', ['edit_ink' => $ink]);
    }
    public function update_ink(Request $request, InkStock $ink)
    {
        $brand = $request->ink_brand === "other" ? $request->other_brand : $request->ink_brand;
        $type = $request->ink_type === "other" ? $request->ink_type_other : $request->ink_type;
        $color = $request->color === "other" ? $request->color_other : $request->color;
        $ink_check = InkStock::where('brand', $brand)->where('type', $type)->where('color', $color)->where('id', '!=', $ink->id)->exists();
        if ($ink_check) {
            return back()->withInput()->with('duplicate_ink', 'Duplicate Ink Entry');
        }
        if ($ink->stock == 0) {
            $status = "Out of Stock";
        } elseif ($ink->stock > $request->reorder_level) {
            $status = "In Stock";
        } else {
            $status = "Low Stock";
        }
        $ink->fill([
            'brand' => $brand,
            'type' => $type,
            'color' => $color,
            'reorder_level' => $request->reorder_level,
            'status' => $status
        ]);
        if ($ink->isDirty()) {
            $ink->save();
        } else {
            return back()->with('info', 'No Change Made');
        }
        return redirect()->route('inventory.ink_stock')->with('success', 'Ink Updated Successfully!')->withFragment('ink_stock');
    }
    public function delete_ink(InkStock $ink)
    {
        return view('inventories.add_ink', ['delete_ink' => $ink]);
    }
    public function remove_ink(InkStock $ink, ActivityLogContext $activityContext)
    {

        $activityContext->start();

        try {
            DB::transaction(function () use ($ink) {

                $ink->transactions()->each(
                    fn($transaction) => $transaction->delete()
                );

                $ink->delete();
            });
        } finally {
            $activityContext->end();
        }
        return redirect(route('inventory.ink_stock'))->with('success', 'Ink Successfully Deleted!')->withFragment('ink_stock');
    }

    public function transaction_form()
    {
        $ink_stock = InkStock::all();
        return view('inventories.ink_transaction', compact('ink_stock'));
    }
    public function transact_form(Request $request, ActivityLogContext $activityContext)
    {
        // dd($request->all());
        $data = $request->validate([
            'movement_type' => ['required', 'in:IN,OUT,ADJUSTMENT',],
            'transactions' => ['required', 'array', 'min:1',],

            'transactions.*.ink_id' => ['required', 'integer', 'exists:ink_stocks,id',],
            'transactions.*.quantity' => ['required', 'numeric', 'gt:0',],
            'transactions.*.receive_by' => ['nullable', 'string', 'max:255',],
            'transactions.*.release_to' => ['nullable', 'string', 'max:255',],

            'transactions.*.adjustment_type' => ['nullable', 'in:increase,decrease',],
            'transactions.*.reason' => ['nullable', 'string', 'max:500',],
        ]);
        // dd('walang error');
        $movementType = $data['movement_type'];

        if ($movementType === 'IN' || $movementType === 'ADJUSTMENT') {

            $inkIds = collect($data['transactions'])
                ->pluck('ink_id');

            if ($inkIds->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'transactions' =>
                    'The same ink cannot be added more than once.',
                ]);
            }
        }

        if ($movementType === 'OUT') {

            $duplicates = collect($data['transactions'])
                ->groupBy(function ($transaction) {
                    return $transaction['ink_id']
                        . '|' .
                        strtolower(trim($transaction['release_to']));
                })
                ->filter(fn($group) => $group->count() > 1);

            if ($duplicates->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'transactions' =>
                    'The same ink cannot be released to the same person more than once.',
                ]);
            }
        }

        // 2. Validate fields based on movement type
        foreach ($data['transactions'] as $index => $transaction) {

            if ($movementType === 'IN') {

                if (empty($transaction['receive_by'])) {
                    throw ValidationException::withMessages([
                        "transactions.$index.receive_by" =>
                        'Receive by is required.',
                    ]);
                }
            } elseif ($movementType === 'OUT') {

                if (empty($transaction['release_to'])) {
                    throw ValidationException::withMessages([
                        "transactions.$index.release_to" =>
                        'Release to is required.',
                    ]);
                }
            } elseif ($movementType === 'ADJUSTMENT') {

                if (empty($transaction['adjustment_type'])) {
                    throw ValidationException::withMessages([
                        "transactions.$index.adjustment_type" =>
                        'Adjustment type is required.',
                    ]);
                }

                if (empty($transaction['reason'])) {
                    throw ValidationException::withMessages([
                        "transactions.$index.reason" =>
                        'Reason is required.',
                    ]);
                }
            }
        }

        $stockErrors = [];

        foreach ($data['transactions'] as $transaction) {

            $ink = InkStock::findOrFail($transaction['ink_id']);

            $quantity = $transaction['quantity'];

            // OUT
            if (
                $movementType === 'OUT' &&
                $ink->stock < $quantity
            ) {
                $stockErrors[] =
                    "Insufficient stock for {$ink->brand} {$ink->type}: {$ink->color}. Available stock: {$ink->stock}.";
            }

            // ADJUSTMENT - decrease
            if (
                $movementType === 'ADJUSTMENT' &&
                $transaction['adjustment_type'] === 'decrease' &&
                $ink->stock < $quantity
            ) {
                $stockErrors[] =
                    "Cannot decrease {$ink->brand} {$ink->type}: {$ink->color}. Available stock: {$ink->stock}.";
            }
        }

        if (!empty($stockErrors)) {
            throw ValidationException::withMessages([
                'transactions' => $stockErrors,
            ]);
        }
        // dd($data);

        //DB TRANSACTION

        $activityContext->start();

        try {
            DB::transaction(function () use ($data, $movementType) {
                foreach ($data['transactions'] as $transaction) {
                    $ink = InkStock::lockForUpdate()->findOrFail($transaction['ink_id']);
                    $quantity = $transaction['quantity'];

                    $willDecrease = $movementType === 'OUT' || ($movementType === 'ADJUSTMENT' && $transaction['adjustment_type'] === 'decrease');

                    // Final stock check
                    if ($willDecrease && $ink->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'transactions' =>
                            "Insufficient stock for {$ink->brand} {$ink->type}: {$ink->color}. Available stock: {$ink->stock}.",
                        ]);
                    }


                    if ($movementType === 'IN' || ($movementType === 'ADJUSTMENT' && $transaction['adjustment_type'] === 'increase')) {
                        $ink->in += $quantity;
                    } else {
                        // OUT or ADJUSTMENT decrease
                        $ink->out += $quantity;
                    }

                    $new_stock = $ink->in - $ink->out;
                    $ink->stock = $new_stock;

                    if ($ink->stock == 0) {
                        $ink->status = "Out of Stock";
                    } elseif ($ink->stock > $ink->reorder_level) {
                        $ink->status = "In Stock";
                    } else {
                        $ink->status = "Low Stock";
                    }

                    $ink->save();

                    InkTransaction::create([
                        'ink_stock_id' => $ink->id,
                        'type' => $movementType,
                        'quantity' => $quantity,
                        'transaction_date' => today(),
                        'received_by' => $transaction['receive_by'] ?? null,
                        'released_to' => $transaction['release_to'] ?? null,
                        'remarks' => $transaction['reason'] ?? null,
                        'adjustment_type' => $transaction['adjustment_type'] ?? null
                    ]);
                }
            });
        } finally {
            $activityContext->end();
        }
        return redirect(route('inventory.ink_stock'))->with('success-transaction', 'Ink Transaction(s) saved successfully')->withFragment('ink_transaction');
    }
    public function ink_export(Request $request)
    {
        return Excel::download(
            new InkStockExport(
                $request->search,
                $request->status
            ),
            'ink_export_' . now()->format('Y-m-d_His') . '.xlsx'
        );
    }
}
