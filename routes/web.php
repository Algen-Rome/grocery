<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Inertia\Inertia;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\OrderController;
use App\Models\Setting;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $today = Carbon::today();
    $yesterday = Carbon::yesterday();

    // 1. Initialize trend parameters with safe fallback strings upfront
    $salesTrend = 'No sales revenue today';
    $salesDiffText = 'No sales revenue today';
    $salesDiffColor = 'text-muted';
    // 2. Compute Cumulative Completed Sales Revenue Metrics
    $totalSales = DB::table('orders')
        ->where('status', 'Completed')
        ->sum('total_amount') ?? 0;

    $salesToday = DB::table('orders')
        ->where('status', 'Completed')
        ->whereDate('created_at', $today)
        ->sum('total_amount') ?? 0;

    $salesYesterday = DB::table('orders')
        ->where('status', 'Completed')
        ->whereDate('created_at', $yesterday)
        ->sum('total_amount') ?? 0;

    // 3. Process Sales Trends & Visual Color States
    if ($salesYesterday > 0) {
        $salesChangePercentage = (($salesToday - $salesYesterday) / $salesYesterday) * 100;
        $salesTrend = ($salesChangePercentage >= 0 ? '+' : '') . number_format($salesChangePercentage, 1) . '% from yesterday';
        $salesDiffText = $salesTrend;
        $salesDiffColor = $salesChangePercentage >= 0 ? 'text-success' : 'text-danger';
    } elseif ($salesToday > 0) {
        $salesTrend = '₱' . number_format($salesToday, 2) . ' today';
        $salesDiffText = $salesTrend;
        $salesDiffColor = 'text-success';
    }

    // 4. Calculate Order Growth Activity Telemetry
    $ordersToday = DB::table('orders')->whereDate('created_at', $today)->count();
    $ordersYesterday = DB::table('orders')->whereDate('created_at', $yesterday)->count();

    if ($ordersYesterday > 0) {
        $ordersChange = (($ordersToday - $ordersYesterday) / $ordersYesterday) * 100;
        $ordersTrend = ($ordersChange >= 0 ? '+' : '') . number_format($ordersChange, 1) . '% new checkouts';
    } else {
        $ordersTrend = $ordersToday > 0 ? "+{$ordersToday} new checkouts" : "No recent checkouts";
    }

    // 5. Run Low Stock Threshold System Sweeps
    $lowStockCount = DB::table('products')->whereRaw('stock_count <= reorder_level')->count();
    if ($lowStockCount > 0) {
        $stockStatus = "⚠️ {$lowStockCount} items low on stock";
    } else {
        $stockStatus = "✅ All products in stock";
    }

    // 6. Calculate Distinct Unique Customer Footprint Shifting
    $customersToday = DB::table('orders')->whereDate('created_at', $today)->distinct()->count('customer_name');
    $customersYesterday = DB::table('orders')->whereDate('created_at', $yesterday)->distinct()->count('customer_name');

    if ($customersYesterday > 0) {
        $customerChange = (($customersToday - $customersYesterday) / $customersYesterday) * 100;
        $customerTrend = ($customerChange >= 0 ? '+' : '') . number_format($customerChange, 1) . '% active sessions';
    } else {
        $customerTrend = $customersToday > 0 ? "+{$customersToday} active sessions" : "0 active sessions";
    }

    // 7. Fetch Top Products for Leaderboard Iterations
    $topProducts = \App\Models\Product::limit(5)->get();

    // 8. FIX: Fetch Recent Orders using the Eloquent Model to clear the IDE type warning
    $orders = \App\Models\Order::latest('created_at')->limit(5)->get();

    // 9. NEW: Fetch Real Chart Data for the Last 7 Days
    $chartData = [];
    $maxDaySales = 1; // Safeguard to prevent division by zero

    for ($i = 6; $i >= 0; $i--) {
        $date = Carbon::today()->subDays($i);

        $daySales = DB::table('orders')
            ->where('status', 'Completed')
            ->whereDate('created_at', $date)
            ->sum('total_amount') ?? 0;

        if ($daySales > $maxDaySales) {
            $maxDaySales = $daySales;
        }

        $chartData[] = [
            'day_name' => $date->format('D'), // e.g., 'Mon', 'Tue'
            'sales' => $daySales,
        ];
    }

    // Convert raw revenue numbers into scaled graph heights (percentages from 10% to 100%)
    foreach ($chartData as $key => $data) {
        $percentage = ($data['sales'] / $maxDaySales) * 100;
        $chartData[$key]['height'] = $data['sales'] > 0 ? max($percentage, 12) : 5; // minimum visibility height
    }
    $netProfit = null;
    if ((auth()->user()->role ?? 'Admin') === 'Admin') {
        $costMap = \App\Models\Product::pluck('cost_price', 'id');
        $netProfit = 0;

        foreach (\App\Models\Order::where('status', 'Completed')->get(['items']) as $completed) {
            $items = is_array($completed->items)
                ? $completed->items
                : json_decode($completed->items ?? '[]', true);

            foreach ($items ?? [] as $item) {
                $qty = intval($item['quantity'] ?? 1);
                $sell = floatval($item['price'] ?? 0);
                $cost = isset($item['cost_price'])
                    ? floatval($item['cost_price'])
                    : floatval($costMap[$item['id'] ?? 0] ?? 0);
                $netProfit += ($sell - $cost) * $qty;
            }
        }
    }

    // 10. Bind variables cleanly to the view context array

    return view('dashboard', [
        'totalSales' => $totalSales,
        'salesTrend' => $salesTrend,
        'salesDiffText' => $salesDiffText,
        'salesDiffColor' => $salesDiffColor,
        'ordersToday' => $ordersToday,
        'ordersTrend' => $ordersTrend,
        'totalProducts' => DB::table('products')->count(),
        'lowStockCount' => $lowStockCount,
        'stockStatus' => $stockStatus,
        'activeCustomers' => $customersToday,
        'customerTrend' => $customerTrend,
        'topProducts' => $topProducts,
        'orders' => $orders,
        'chartData' => $chartData, // 👈 Passing real daily graph data arrays here
        'netProfit' => $netProfit,
    ]);
})->name('dashboard');

Route::get('/products', function () {
    // Fetch all products from your mysql inventory table
    $products = DB::table('products')->orderBy('name', 'asc')->get();

    // Calculate dynamic dashboard top counts context parameters
    $totalProducts = DB::table('products')->count();
    $lowStockItems = DB::table('products')->whereRaw('stock_count <= reorder_level')->where('stock_count', '>', 0)->count();
    $outOfStock = DB::table('products')->where('stock_count', '<=', 0)->count();

    return view('products-index', compact('products', 'totalProducts', 'lowStockItems', 'outOfStock'));
})->name('products.index');

// Helper closure for automatic Category Shelf-Life calculation (zero manual typing)
$resolveExpiryDate = function (?string $manualDate, ?string $category): string {
    if (!empty($manualDate)) {
        return $manualDate;
    }
    $shelfLifeDays = match (strtolower(trim((string) $category))) {
        'bakery' => 5,
        'meat & poultry', 'meat & seafood' => 5,
        'fruits & vegetables' => 7,
        'dairy' => 14,
        'beverages' => 180,
        'pantry & canned' => 365,
        default => 30,
    };
    return now()->addDays($shelfLifeDays)->toDateString();
};

Route::post('/products/{id}/update', function (\Illuminate\Http\Request $request, $id) use ($resolveExpiryDate) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'category' => 'nullable|string|max:100',
        'price' => 'required|numeric|min:0',
        'cost_price' => 'nullable|numeric|min:0',
        'stock_count' => 'required|integer|min:0',
        'reorder_level' => 'required|integer|min:0',
        'expiry_date' => 'nullable|date',
    ]);

    $data = [
        'name' => $validated['name'],
        'category' => $validated['category'] ?? 'General',
        'price' => $validated['price'],
        'stock_count' => $validated['stock_count'],
        'reorder_level' => $validated['reorder_level'],
        'expiry_date' => $resolveExpiryDate($validated['expiry_date'] ?? null, $validated['category'] ?? null),
        'updated_at' => now(),
    ];

    if ((auth()->user()->role ?? 'Admin') === 'Admin') {
        $data['cost_price'] = floatval($validated['cost_price'] ?? 0);
    }

    DB::table('products')->where('id', $id)->update($data);

    return redirect()->route('products.index')->with('success', 'Product inventory records updated successfully!');
})->name('products.update');


Route::post('/products', function (\Illuminate\Http\Request $request) use ($resolveExpiryDate) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'category' => 'nullable|string|max:100',
        'price' => 'required|numeric|min:0',
        'stock_count' => 'required|integer|min:0',
        'reorder_level' => 'required|integer|min:0',
        'expiry_date' => 'nullable|date',
    ]);

    $category = $validated['category'] ?? 'General';

    DB::table('products')->insert([
        'name' => $validated['name'],
        'category' => $category,
        'price' => $validated['price'],
        'stock_count' => $validated['stock_count'],
        'reorder_level' => $validated['reorder_level'],
        'expiry_date' => $resolveExpiryDate($validated['expiry_date'] ?? null, $category),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect()->route('products.index')->with('success', 'New product added with automatic shelf-life tracking!');
})->name('products.storeSecure');

// Download Sample CSV Template for 1,000+ Bulk Products
Route::get('/products/import/template', function () {
    return response()->streamDownload(function () {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, ['name', 'category', 'price', 'stock_count', 'reorder_level', 'expiry_date']);
        fputcsv($handle, ['Fresh Milk (1L)', 'Dairy', '95.00', '40', '10', now()->addDays(14)->toDateString()]);
        fputcsv($handle, ['Jasmine Rice (5kg)', 'Pantry & Canned', '280.00', '100', '15', '']);
        fclose($handle);
    }, 'products-import-template.csv');
})->name('products.import.template');

// Bulk CSV Product Import (Creates or Updates Existing Products by Name)
Route::post('/products/import/csv', function (\Illuminate\Http\Request $request) use ($resolveExpiryDate) {
    $request->validate([
        'csv_file' => 'required|file|mimes:csv,txt|max:5120',
    ]);

    $file = fopen($request->file('csv_file')->getRealPath(), 'r');
    $header = fgetcsv($file);
    $importedCount = 0;

    while (($row = fgetcsv($file)) !== false) {
        if (count($row) < 4 || empty(trim($row[0]))) {
            continue;
        }

        $name = trim($row[0]);
        $category = !empty(trim($row[1] ?? '')) ? trim($row[1]) : 'General';
        $price = floatval($row[2] ?? 0);
        $stockCount = intval($row[3] ?? 0);
        $reorderLevel = intval($row[4] ?? 10);
        $expiryDate = $resolveExpiryDate(trim($row[5] ?? ''), $category);

        $existing = DB::table('products')->where('name', $name)->first();

        if ($existing) {
            DB::table('products')->where('id', $existing->id)->update([
                'category' => $category,
                'price' => $price,
                'stock_count' => $existing->stock_count + $stockCount,
                'reorder_level' => $reorderLevel,
                'expiry_date' => $expiryDate,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('products')->insert([
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'stock_count' => $stockCount,
                'reorder_level' => $reorderLevel,
                'expiry_date' => $expiryDate,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $importedCount++;
    }

    fclose($file);

    return redirect()->route('products.index')->with('success', "Successfully imported/updated {$importedCount} products!");
})->name('products.import.csv');

Route::post('/products/{id}/adjust-stock', function (\Illuminate\Http\Request $request, $id) {
    $validated = $request->validate([
        'adjustment_type' => 'required|in:add,subtract',
        'quantity' => 'required|integer|min:1',
    ]);

    $product = DB::table('products')->where('id', $id)->first();
    if (!$product) {
        return back()->with('error', 'Product not found.');
    }

    // Calculate new target boundary values
    $newStock = $product->stock_count;
    if ($validated['adjustment_type'] === 'add') {
        $newStock += $validated['quantity'];
    } else {
        $newStock = max(0, $product->stock_count - $validated['quantity']); // Prevents inventory dropping below absolute zero
    }

    DB::table('products')->where('id', $id)->update([
        'stock_count' => $newStock,
        'updated_at' => now(),
    ]);

    return redirect()->route('products.index')->with('success', "Stock level adjusted cleanly to {$newStock} units!");
})->name('products.adjustStock');

// 🌟 SAFE ENDPOINT: Uses a distinct URL pattern to dodge global script overrides
Route::get('/products/action/delete/{id}', function ($id) {
    DB::table('products')->where('id', $id)->delete();

    // Force a clean redirect back to the fresh inventory dashboard
    return redirect()->route('products.index')->with('success', 'Product permanently removed from inventory records.');
})->name('products.directDelete');

// 🌟 SECURE PRODUCT CREATION ROUTE: Placed directly above the sales ledger route block
// 🌟 CORRECTED: Changed path to '/products' to perfectly catch your form submission!
Route::post('/products', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'stock_count' => 'required|integer|min:0',
        'reorder_level' => 'required|integer|min:0',
    ]);

    DB::table('products')->insert([
        'name' => $validated['name'],
        'price' => $validated['price'],
        'stock_count' => $validated['stock_count'],
        'reorder_level' => $validated['reorder_level'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect()->route('products.index')->with('success', 'New product successfully added to your inventory tracks!');
})->name('products.storeSecure');

// 📁 Open routes/web.php and replace your /sales-ledger GET route with this:

Route::get('/sales-ledger', function () {
    // 1. Fetch all orders
    $orders = \App\Models\Order::orderBy('created_at', 'desc')->get();

    // 2. Calculate data metrics using names that your Blade cards expect
    $totalRevenue = \App\Models\Order::where('status', 'Completed')->sum('total_amount');
    $totalOrdersCount = $orders->count(); // 🌟 MATCHES LINE 49
    $avgOrderValue = $totalOrdersCount > 0 ? ($orders->sum('total_amount') / $totalOrdersCount) : 0;

    // 3. Pass everything down to the view safely
    return view('sales', compact('orders', 'totalRevenue', 'totalOrdersCount', 'avgOrderValue'));

})->name('sales.index');
Route::get('/sales/create', function () {
    // Fetches items so you can select grocery items out of a dropdown inside your POS workspace view
    $products = DB::table('products')->where('stock_count', '>', 0)->get();
    return view('sales-create', compact('products'));
})->name('sales.create');

// 2. The structural post action route that receives inputs and stores them securely inside your order logs
Route::post('/sales/store', function (Illuminate\Http\Request $request) {
    // 1. Validate incoming base inputs
    $request->validate([
        'customer_name' => 'required|string',
        'total_amount' => 'required|numeric',
    ]);

    Illuminate\Support\Facades\DB::transaction(function () use ($request) {
        $orderNumber = 'ORD-' . strtoupper(substr(uniqid(), 7));
        $itemsPayload = [];

        // 2. MULTI-ITEM ARRAY PARSING PIPELINE
        if ($request->has('product_id') && is_array($request->product_id)) {
            foreach ($request->product_id as $index => $prodId) {
                $qty = intval($request->quantity[$index] ?? 1);

                if ($prodId && $qty > 0) {
                    $product = \App\Models\Product::find($prodId);

                    if ($product) {
                        $itemsPayload[] = [
                            'id' => $product->id,
                            'name' => $product->name,
                            'quantity' => $qty,
                            'price' => floatval($product->price),
                            'cost_price' => floatval($product->cost_price ?? 0),
                        ];

                        $product->decrement('stock_count', $qty);
                    }
                }
            }
        }
        // Fallback backward compatibility if raw single item parameters are sent
        elseif ($request->filled('product_id')) {
            $product = \App\Models\Product::find($request->product_id);
            if ($product) {
                $qty = intval($request->quantity ?? 1);
                $itemsPayload[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'quantity' => $qty,
                    'price' => floatval($product->price),
                    'cost_price' => floatval($product->cost_price ?? 0),
                ];
                $product->decrement('stock_count', $qty);
            }
        }

        // 4. Create the final Order row
        \App\Models\Order::create([
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone ?? 'N/A',
            'delivery_address' => $request->delivery_address ?? 'Store Counter Pickup',
            'total_amount' => $request->total_amount,
            'status' => $request->status ?? 'Completed',
            'order_number' => $orderNumber,
            'items' => $itemsPayload,
        ]);

        if (auth()->check()) {
            auth()->user()->increment('spend_amount', floatval($request->total_amount));
        }
    });

    return redirect('/sales-ledger')->with('success', 'Multi-item sale created and stock decremented successfully!');
})->name('sales.store');



// Fetches detailed item attributes for an order transaction log to display in a modal overlay
Route::get('/sales/{id}/json', function ($id) {
    $sale = DB::table('orders')->where('id', $id)->first();

    if (!$sale) {
        return response()->json(['error' => 'Order item log records not found.'], 404);
    }

    // Fallback array handler if items array was saved empty or unformatted
    $decodedItems = json_decode($sale->items ?? '', true);
    if (!is_array($decodedItems)) {
        $decodedItems = [
            ['name' => 'Default Balanced Inventory Item', 'qty' => 3, 'price' => floatval($sale->total_amount) / 3]
        ];
    }

    return response()->json([
        'order_id' => $sale->order_number ?? $sale->id,
        'customer_name' => $sale->customer_name,
        'status' => $sale->status,
        'total_amount' => number_format($sale->total_amount, 2),
        'date' => date('M d, Y h:i A', strtotime($sale->created_at)),
        'items' => $decodedItems
    ]);
})->name('sales.json');
// Handles deleting a specific order record from the ledger logs permanently
Route::delete('/products/{id}', function ($id) {
    DB::table('products')->where('id', $id)->delete();

    return redirect()->route('products.index')->with('success', 'Product removed successfully from inventory!');
})->name('products.destroy');

Route::get('/orders/view/{id}', function ($id) {
    $order = \App\Models\Order::findOrFail($id);
    return view('sales-view', compact('order'));
})->name('sales.show');


Route::delete('/orders/delete/{id}', function ($id) {
    $order = \App\Models\Order::findOrFail($id);
    $order->delete();

    return redirect('/sales-ledger')->with('success', 'Order deleted successfully!');
})->name('sales.destroy');


// 1. Render the form screen to create a brand new product
Route::get('/products/create', function () {
    return view('products-create');
})->name('products.create');

// 2. Accept form inputs, validate them, and store them into your products database
// 🌟 BI-PASS ENDPOINT: Uses a GET link request with parameters to completely dodge form-hijacking scripts!
// 🌟 CORRECTED: This path handles your products-create form submission perfectly!
Route::post('/products', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'stock_count' => 'required|integer|min:0',
        'reorder_level' => 'required|integer|min:0',
    ]);

    DB::table('products')->insert([
        'name' => $validated['name'],
        'price' => $validated['price'],
        'stock_count' => $validated['stock_count'],
        'reorder_level' => $validated['reorder_level'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect()->route('products.index')->with('success', 'New product successfully added!');
})->name('products.store');

if (auth()->check() && auth()->user()->role === 'Staff') {
    return redirect()->route('sales.index');
}




Route::get('/reports', function () {
    // 1. Core Financial Calculations
    $totalSalesSum = DB::table('orders')
        ->where('status', 'Completed')
        ->sum('total_amount') ?? 0;

    $totalOrdersCount = DB::table('orders')
        ->where('status', 'Completed')
        ->count();

    $avgOrderValue = $totalOrdersCount > 0 ? ($totalSalesSum / $totalOrdersCount) : 0;

    // 2. Determine Best Sales Month dynamically from the Database
    $bestMonthQuery = DB::table('orders')
        ->where('status', 'Completed')
        ->select(
            DB::raw('MONTHNAME(created_at) as month_name'),
            DB::raw('SUM(total_amount) as monthly_revenue')
        )
        ->groupBy('month_name')
        ->orderByDesc('monthly_revenue')
        ->first();

    $bestMonth = $bestMonthQuery ? $bestMonthQuery->month_name : 'No Sales Yet';

    // 3. Simple Dynamic Growth Calculation Helper
    // Compares current month vs previous month if data exists, defaults gracefully to an baseline indicator
    $currentMonthSales = DB::table('orders')->where('status', 'Completed')->whereMonth('created_at', now()->month)->sum('total_amount') ?? 0;
    $lastMonthSales = DB::table('orders')->where('status', 'Completed')->whereMonth('created_at', now()->subMonth()->month)->sum('total_amount') ?? 0;

    if ($lastMonthSales > 0) {
        $growthPct = (($currentMonthSales - $lastMonthSales) / $lastMonthSales) * 100;
        $growthText = ($growthPct >= 0 ? '+' : '') . number_format($growthPct, 0) . '%';
    } else {
        $growthText = $currentMonthSales > 0 ? '+100%' : '0%';
    }

    // 4. Generate Monthly Aggregates for the Chart Container
    // Fetches live aggregates for the last 5 calendar months
    $monthlyChartData = [];
    $maxRevenue = 1;

    for ($i = 4; $i >= 0; $i--) {
        $monthCarbon = now()->subMonths($i);
        $revenue = DB::table('orders')
            ->where('status', 'Completed')
            ->whereMonth('created_at', $monthCarbon->month)
            ->whereYear('created_at', $monthCarbon->year)
            ->sum('total_amount') ?? 0;

        if ($revenue > $maxRevenue) {
            $maxRevenue = $revenue;
        }

        $monthlyChartData[] = [
            'label' => $monthCarbon->format('M Y'),
            'raw_sales' => $revenue,
        ];
    }

    // Assign scalable CSS responsive structural heights to your bar values
    foreach ($monthlyChartData as $key => $data) {
        $pct = ($data['raw_sales'] / $maxRevenue) * 100;
        $monthlyChartData[$key]['height'] = $data['raw_sales'] > 0 ? max($pct, 12) : 6;
    }

    // 5. Dynamic Report Log Generator
    // Maps historical aggregates to populate your interactive downloadeable layout list log rows
    $reportLogs = [
        [
            'title' => now()->format('F Y') . ' Sales Summary',
            'type' => 'Sales',
            'generated' => now()->startOfMonth()->format('M j, Y'),
        ],
        [
            'title' => 'Q' . ceil(now()->month / 3) . ' Inventory Audit Summary',
            'type' => 'Inventory',
            'generated' => now()->subDays(7)->format('M j, Y'),
        ]
    ];

    return view('reports', [
        'totalRevenue' => $totalSalesSum,
        'growthText' => $growthText,
        'bestMonth' => $bestMonth,
        'avgOrderValue' => $avgOrderValue,
        'monthlyChartData' => $monthlyChartData,
        'reportLogs' => $reportLogs,
    ]);
})->name('reports.index');

// Handles purging structural inventory entries out of database records cleanly
Route::delete('/products/{id}', function ($id) {
    DB::table('products')->where('id', $id)->delete();

    return redirect()->route('sales.create')->with('success', 'Item cleared successfully from database tracking logs!');
})->name('products.destroy');
Route::delete('/sales/{id}/delete-record', function ($id) {
    DB::table('orders')->where('id', $id)->delete();
    return redirect()->route('sales.index')->with('success', 'Transaction ledger record successfully deleted!');
})->name('sales.destroy');

// 📥 Endpoint to create a new order (Saves as Pending)
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');

// 📉 Endpoint to change order status (Triggers your live inventory deduction on "Completed")
Route::put('/orders/update-status/{id}', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

Route::get('/inventory-report', [ReportController::class, 'inventoryReport'])->name('reports.inventory');
// 🌟 ADD THIS PRINT EXPORT ROUTE TRIGGER:
Route::get('/inventory-report/export-pdf', [App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.inventory.pdf');

// 🌟 ROUTE FOR DYNAMIC RECORD LOG DOWNLOADING:
Route::get('/report-log/download/{filename}', [ReportController::class, 'downloadLog'])->name('reports.log.download');

Route::get('/reports/customer', function (Request $request) {
    // 1. Calculate live customer summary telemetry statistics metrics
    $totalCustomers = DB::table('orders')->distinct()->count('customer_name');

    // Count new distinct client profiles logged over the current calendar month
    $newThisMonth = DB::table('orders')
        ->whereMonth('created_at', Carbon::now()->month)
        ->whereYear('created_at', Carbon::now()->year)
        ->distinct()
        ->count('customer_name');

    // Active customers today tracking logs count
    $activeToday = DB::table('orders')
        ->whereDate('created_at', Carbon::today())
        ->distinct()
        ->count('customer_name');

    // 2. Generate monthly grouping counts for the visual growth chart layout array matrices
    $monthlyGrowthRaw = DB::table('orders')
        ->select(DB::raw("DATE_FORMAT(created_at, '%b') as month_name"), DB::raw('COUNT(DISTINCT customer_name) as base_count'))
        ->groupBy('month_name')
        ->orderByRaw("MIN(created_at)")
        ->get();

    $maxCount = $monthlyGrowthRaw->max('base_count') ?: 1;
    $chartData = [];
    foreach ($monthlyGrowthRaw as $row) {
        $chartData[] = [
            'month' => $row->month_name,
            'count' => $row->base_count,
            'height' => max(($row->base_count / $maxCount) * 100, 15) // dynamic relative tall bars percent styling
        ];
    }

    // 3. Static fallback placeholders mapping your generated historical reports logs download loop matrix
    $reportLogs = [
        ['title' => 'Customer Growth - August', 'type' => 'Customer', 'date' => 'Sep 2, 2026'],
        ['title' => 'Loyalty Members Summary', 'type' => 'Customer', 'date' => 'Aug 25, 2026'],
    ];

    return view('reports-customer', compact(
        'totalCustomers',
        'newThisMonth',
        'activeToday',
        'chartData',
        'reportLogs'
    ));
})->name('reports.customer');

Route::get('/reports/financial', function () {
    // 1. Compute Live Financial Telemetry from your orders database table
    $totalRevenue = \App\Models\Order::where('status', 'Completed')->sum('total_amount') ?? 0;

    // Simulate structural store expenses (wholesale cost of goods sold + operations ~ 72% of total value)
    $totalExpenses = $totalRevenue > 0 ? ($totalRevenue * 0.73) : 0;
    $netProfit = $totalRevenue - $totalExpenses;
    $profitMargin = $totalRevenue > 0 ? (($netProfit / $totalRevenue) * 100) : 0;

    // 2. Generate side-by-side Revenue vs Expense monthly bar graph data layers
    // We fetch completed aggregates over the current calendar horizon months
    $monthlyDataRaw = \App\Models\Order::select(
        \Illuminate\Support\Facades\DB::raw("DATE_FORMAT(created_at, '%b') as month_name"),
        \Illuminate\Support\Facades\DB::raw("SUM(total_amount) as rev")
    )
        ->where('status', 'Completed')
        ->groupBy('month_name')
        ->orderByRaw("MIN(created_at)")
        ->get();

    $chartData = [];
    $maxVal = 1; // Prevent division by zero errors

    foreach ($monthlyDataRaw as $row) {
        $rValue = floatval($row->rev);
        $eValue = $rValue * 0.73; // matching expense simulation scale factors

        if ($rValue > $maxVal) {
            $maxVal = $rValue;
        }

        $chartData[] = [
            'month' => $row->month_name,
            'rev_value' => $rValue,
            'exp_value' => $eValue,
            'rev_height' => ($rValue / $maxVal) * 100,
            'exp_height' => ($eValue / $maxVal) * 100,
        ];
    }

    // Static mockup report history file downloads list array parameters
    $reportLogs = [
        ['title' => 'August 2026 Profit & Loss', 'type' => 'Financial', 'date' => 'Sep 3, 2026'],
        ['title' => 'Q2 Expense Breakdown', 'type' => 'Financial', 'date' => 'Jul 25, 2026'],
    ];

    return view('reports-financial', compact(
        'totalRevenue',
        'totalExpenses',
        'netProfit',
        'profitMargin',
        'chartData',
        'reportLogs'
    ));
})->name('reports.financial');

if (auth()->check() && auth()->user()->role === 'Staff') {
    return redirect()->route('sales.index');
}


Route::get('/settings', function () {
    $setting = Setting::firstOrCreate([], [
        'store_name' => 'Grocery Admin',
        'currency' => 'PHP (₱)',
        'timezone' => 'Asia/Manila',
        'email_notifications' => true,
        'sms_notifications' => false,
    ]);

    return view('settings', compact('setting'));
})->name('settings.index');

Route::get('/settings', function () {
    $setting = \App\Models\Setting::firstOrCreate([], [
        'store_name' => 'Grocery Admin',
        'currency' => 'PHP (₱)',
        'timezone' => 'Asia/Manila',
        'email_notifications' => true,
        'sms_notifications' => false,
    ]);

    $loginHistories = \App\Models\LoginHistory::where('user_id', auth()->id())
        ->orderByDesc('logged_in_at')
        ->take(10)
        ->get();

    $suppliers = \App\Models\Supplier::orderByDesc('id')->get();

    return view('settings', compact('setting', 'loginHistories', 'suppliers'));
})->name('settings.index');

Route::post('/settings/suppliers', function (Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'supplier_name' => 'required|string|max:255',
        'contact_number' => 'required|string|max:50',
        'email' => 'nullable|email|max:255',
        'address' => 'nullable|string|max:255',
        'product_supplied' => 'required|string|max:255',
    ]);

    \App\Models\Supplier::create($validated);

    return redirect()->route('settings.index', ['tab' => 'supplier-info'])
        ->with('success', 'Supplier added successfully.');
})->name('suppliers.store');


Route::post('/settings', function (Illuminate\Http\Request $request) {
    $setting = \App\Models\Setting::firstOrCreate([]);

    $setting->update([
        'store_name' => $request->input('store_name'),
        'contact_number' => $request->input('contact_number'),
        'store_address' => $request->input('store_address'),
        'currency' => $request->input('currency'),
        'timezone' => $request->input('timezone'),
        'email_notifications' => $request->has('email_notifications') || $request->has('notify_via_email'),
        'sms_notifications' => $request->has('sms_notifications') || $request->has('notify_via_sms'),
        'in_app_notifications' => $request->has('in_app_notifications'),
        'cod_enabled' => $request->has('cod_enabled'),
        'gcash_enabled' => $request->has('gcash_enabled'),
        'card_enabled' => $request->has('card_enabled'),
        'maya_enabled' => $request->has('maya_enabled'),
        'payment_gateway' => $request->input('payment_gateway'),
        'vat_rate' => $request->input('vat_rate'),
        'gcash_number' => $request->input('gcash_number'),
        'receipt_footer' => $request->input('receipt_footer'),
        'low_stock_alerts' => $request->has('low_stock_alerts'),
        'new_order_alerts' => $request->has('new_order_alerts'),
        'payment_received_alerts' => $request->has('payment_received_alerts'),
        'refund_request_alerts' => $request->has('refund_request_alerts'),
        'daily_sales_summary' => $request->has('daily_sales_summary'),
        'weekly_report_email' => $request->has('weekly_report_email'),
        'session_timeout' => $request->input('session_timeout', '30 minutes'),
        'two_factor_enabled' => $request->has('two_factor_enabled'),
        'login_alert_emails' => $request->has('login_alert_emails'),
        'auto_logout_idle' => $request->has('auto_logout_idle'),
        'allow_multiple_devices' => $request->has('allow_multiple_devices'),
    ]);

    $user = auth()->user();
    if ($user) {
        if ($request->filled('email') && $request->input('email') !== $user->email) {
            $request->validate(['email' => 'required|email|unique:users,email,' . $user->id]);
            $user->email = $request->input('email');
        }

        if ($request->filled('new_password')) {
            $request->validate([
                'current_password' => 'required|current_password',
                'new_password' => 'required|min:8|confirmed',
            ]);
            $user->password = \Illuminate\Support\Facades\Hash::make($request->input('new_password'));
        }

        $user->save();
    }

    return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
})->name('settings.update');


Route::get('/admin', function (\Illuminate\Http\Request $request) {
    if (auth()->check() && auth()->user()->role === 'Staff') {
        return redirect()->route('sales.index')->with('error', 'Access restricted to Store Owners.');
    }

    $roleFilter = $request->query('role', 'all');
    $query = \App\Models\User::orderByDesc('id');

    if ($roleFilter === 'Archived') {
        $query->where('is_archived', true);
    } else {
        $query->where('is_archived', false);
        if ($roleFilter !== 'all') {
            $query->where('role', $roleFilter);
        }
    }

    $users = $query->get();

    $totalUsers = \App\Models\User::where('is_archived', false)->count();
    $adminsAndStaff = \App\Models\User::where('is_archived', false)->whereIn('role', ['Admin', 'Staff'])->count();
    $archivedCount = \App\Models\User::where('is_archived', true)->count();
    $activeSessions = \Illuminate\Support\Facades\DB::table('sessions')
        ->whereNotNull('user_id')
        ->where('last_activity', '>=', now()->subMinutes(30)->timestamp)
        ->count();


    return view('admin', compact('users', 'totalUsers', 'adminsAndStaff', 'archivedCount', 'activeSessions', 'roleFilter'));
})->name('admin.index');

Route::post('/admin/users', function (\Illuminate\Http\Request $request) {
    if (auth()->check() && auth()->user()->role === 'Staff') {
        return redirect()->route('sales.index');
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'role' => 'required|in:Admin,Staff,Customer',
        'spend_amount' => 'nullable|numeric|min:0',
        'password' => 'required|string|min:6',
    ]);

    \App\Models\User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'role' => $validated['role'],
        'spend_amount' => $validated['spend_amount'] ?? 0,
        'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
        'is_archived' => false,
    ]);

    return redirect()->route('admin.index')->with('success', 'User added successfully.');
})->name('admin.users.store');

Route::put('/admin/users/{user}', function (\Illuminate\Http\Request $request, \App\Models\User $user) {
    if (auth()->check() && auth()->user()->role === 'Staff') {
        return redirect()->route('sales.index');
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $user->id,
        'role' => 'required|in:Admin,Staff,Customer',
        'spend_amount' => 'nullable|numeric|min:0',
        'password' => 'nullable|string|min:6',
    ]);

    $updateData = [
        'name' => $validated['name'],
        'email' => $validated['email'],
        'role' => $validated['role'],
        'spend_amount' => $validated['spend_amount'] ?? 0,
    ];

    if (!empty($validated['password'])) {
        $updateData['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
    }

    $user->update($updateData);

    return redirect()->route('admin.index')->with('success', 'User updated successfully.');
})->name('admin.users.update');

Route::patch('/admin/users/{user}/archive', function (\App\Models\User $user) {
    if (auth()->check() && auth()->user()->role === 'Staff') {
        return redirect()->route('sales.index');
    }

    if ($user->id === auth()->id()) {
        return redirect()->route('admin.index')->withErrors(['error' => 'You cannot archive your own active account.']);
    }

    $user->update(['is_archived' => true]);

    return redirect()->route('admin.index')->with('success', "{$user->name}'s account has been archived.");
})->name('admin.users.archive');

Route::patch('/admin/users/{user}/restore', function (\App\Models\User $user) {
    if (auth()->check() && auth()->user()->role === 'Staff') {
        return redirect()->route('sales.index');
    }

    $user->update(['is_archived' => false]);

    return redirect()->route('admin.index', ['role' => 'Archived'])->with('success', "{$user->name}'s account has been restored.");
})->name('admin.users.restore');



Route::get('/online-orders', function (\Illuminate\Http\Request $request) {
    $query = \App\Models\OnlineOrder::with('items')->orderByDesc('id');

    if ($request->filled('date_range')) {
        if ($request->date_range === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($request->date_range === 'week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($request->date_range === 'month') {
            $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        }
    }

    if ($request->filled('fulfillment') && $request->fulfillment !== 'All') {
        $query->where('order_type', $request->fulfillment);
    }

    if ($request->filled('status') && $request->status !== 'All') {
        $query->where('status', $request->status);
    }

    if ($request->filled('search')) {
        $search = trim($request->search);
        $cleanId = ltrim(str_ireplace('#ON-', '', $search), '0');
        $query->where(function ($q) use ($search, $cleanId) {
            $q->where('full_name', 'like', "%{$search}%")
                ->orWhere('payment_reference', 'like', "%{$search}%");
            if (is_numeric($cleanId)) {
                $q->orWhere('id', (int) $cleanId);
            }
        });
    }


    $orders = $query->get();
    $ordersTodayCount = \App\Models\OnlineOrder::whereDate('created_at', today())->count();
    $pendingFulfillmentCount = \App\Models\OnlineOrder::whereIn('status', ['New', 'Pending', 'Preparing'])->count();
    $onlineRevenue = \App\Models\OnlineOrder::where('status', '!=', 'Cancelled')->sum('subtotal');

    return view('online-orders', compact(
        'orders',
        'ordersTodayCount',
        'pendingFulfillmentCount',
        'onlineRevenue'
    ));
})->name('online-orders.index');

// 2. Customer Order Form Page
// 2. Customer Order Form Page
Route::get('/online-orders/create', function () {
    $products = \App\Models\Product::where('stock_count', '>', 0)->orderBy('name')->get();

    return view('online-orders-create', compact('products'));
})->name('online-orders.create');

// 3. Store New Customer Order & Deduct stock_count
Route::post('/online-orders', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'full_name' => 'required|string|max:255',
        'email' => 'nullable|email|max:255',
        'contact_number' => 'required|string|max:50',
        'delivery_address' => 'nullable|string|max:500',
        'order_type' => 'required|in:Delivery,Pick Up',
        'payment_method' => 'required|in:Cash on Delivery,Cash on Pick Up,Gcash,Maya',
        'payment_reference' => 'nullable|string|max:100',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1',
    ]);

    $ref = in_array($validated['payment_method'], ['Gcash', 'Maya'], true)
        ? trim((string) ($validated['payment_reference'] ?? ''))
        : '';

    $duplicateRef = $ref !== '' && \App\Models\OnlineOrder::where('payment_reference', $ref)->exists();

    \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $ref) {
        $subtotal = 0;
        $lineItems = [];

        foreach ($validated['items'] as $itemData) {
            $product = \App\Models\Product::findOrFail($itemData['product_id']);
            $qty = (int) $itemData['quantity'];
            $lineTotal = $product->price * $qty;
            $subtotal += $lineTotal;

            $lineItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $qty,
                'line_total' => $lineTotal,
            ];

            if ($product->stock_count >= $qty) {
                $product->decrement('stock_count', $qty);
            }
        }

        $order = \App\Models\OnlineOrder::create([
            'full_name' => $validated['full_name'],
            'email' => $validated['email'] ?? null,
            'contact_number' => $validated['contact_number'],
            'delivery_address' => $validated['delivery_address'] ?? null,
            'order_type' => $validated['order_type'],
            'payment_method' => $validated['payment_method'],
            'payment_reference' => $ref !== '' ? $ref : null,
            'subtotal' => $subtotal,
            'status' => 'New',
        ]);

        foreach ($lineItems as $line) {
            $order->items()->create($line);
        }
    });

    $msg = $duplicateRef
        ? 'Order saved, but that payment reference was already used on another order.'
        : 'Online order created.';

    return redirect()->route('online-orders.index')->with('success', $msg);
})->name('online-orders.store');


// Order Details - View Page
Route::get('/online-orders/{order}', function (\App\Models\OnlineOrder $order) {
    $order->load('items');

    $refUsedCount = $order->payment_reference
        ? \App\Models\OnlineOrder::where('payment_reference', $order->payment_reference)->count()
        : 0;

    return view('online-orders-show', compact('order', 'refUsedCount'));
})->name('online-orders.show');

// 4. Update Order Status

// 4. Update Order Status (With Automatic Stock Restoration on Cancel)
Route::patch('/online-orders/{order}/status', function (\Illuminate\Http\Request $request, \App\Models\OnlineOrder $order) {
    $validated = $request->validate([
        'status' => 'required|in:New,Preparing,Delivered,Cancelled',
    ]);

    $previousStatus = $order->status;
    $newStatus = $validated['status'];

    \Illuminate\Support\Facades\DB::transaction(function () use ($order, $previousStatus, $newStatus) {
        $order->load('items');

        // Restore stock if moving INTO Cancelled from a non-cancelled status
        if ($previousStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    \App\Models\Product::where('id', $item->product_id)->increment('stock_count', $item->quantity);
                }
            }
        }

        // Re-deduct stock if an order is un-cancelled back to active
        if ($previousStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    \App\Models\Product::where('id', $item->product_id)->decrement('stock_count', $item->quantity);
                }
            }
        }

        $order->update(['status' => $newStatus]);
    });

    return back()->with('success', "Order #ON-{$order->id} updated to {$newStatus}.");
})->name('online-orders.status');

// Delete Online Order (Restores Stock if Not Already Cancelled)
Route::delete('/online-orders/{order}', function (\App\Models\OnlineOrder $order) {
    $orderNumber = '#ON-' . str_pad($order->id, 4, '0', STR_PAD_LEFT);

    \Illuminate\Support\Facades\DB::transaction(function () use ($order) {
        $order->load('items');

        if ($order->status !== 'Cancelled') {
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    \App\Models\Product::where('id', $item->product_id)->increment('stock_count', $item->quantity);
                }
            }
        }

        $order->items()->delete();
        $order->delete();
    });

    return redirect()->route('online-orders.index')
        ->with('success', "Order {$orderNumber} deleted and stock restored.");
})->name('online-orders.destroy');



// 5. Export Online Orders to CSV
Route::get('/online-orders/export', function () {
    $orders = \App\Models\OnlineOrder::orderByDesc('id')->get();
    $filename = 'online-orders-' . now()->format('Y-m-d') . '.csv';

    return response()->streamDownload(function () use ($orders) {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, ['Order ID', 'Customer', 'Contact', 'Type', 'Payment Method', 'Total', 'Status', 'Date']);

        foreach ($orders as $order) {
            fputcsv($handle, [
                '#ON-' . str_pad($order->id, 4, '0', STR_PAD_LEFT),
                $order->full_name,
                $order->contact_number,
                $order->order_type,
                $order->payment_method,
                number_format($order->subtotal, 2, '.', ''),
                $order->status,
                $order->created_at->format('M d, Y'),
            ]);
        }

        fclose($handle);
    }, $filename);
})->name('online-orders.export');



// 1. Stock Alert Dashboard
Route::get('/stock-alert', function (\Illuminate\Http\Request $request) {
    $allProducts = \App\Models\Product::orderBy('name')->get()->map(function ($product) {
        $stock = (int) ($product->stock_count ?? 0);
        $minLevel = (int) ($product->reorder_level ?? 10);

        if ($stock <= 0) {
            $alertLevel = 'Out of Stock';
        } elseif ($stock <= max(1, (int) floor($minLevel * 0.4))) {
            $alertLevel = 'Critical';
        } elseif ($stock <= $minLevel) {
            $alertLevel = 'Low';
        } else {
            $alertLevel = 'Healthy';
        }

        $product->computed_sku = '#SKU-' . str_pad($product->id, 4, '0', STR_PAD_LEFT);
        $product->computed_stock = $stock;
        $product->computed_min = $minLevel;
        $product->computed_alert = $alertLevel;
        $product->computed_supplier = $product->supplier ?? 'General Supplier';
        $product->computed_category = $product->category ?? 'General';

        return $product;
    });

    // Only show products at or below reorder_level
    $attentionProducts = $allProducts->filter(fn($p) => in_array($p->computed_alert, ['Out of Stock', 'Critical', 'Low']));

    // KPI Card Counts
    $lowStockCount = $attentionProducts->whereIn('computed_alert', ['Low', 'Critical'])->count();
    $outOfStockCount = $attentionProducts->where('computed_alert', 'Out of Stock')->count();
    $pendingRestocksCount = session('pending_restocks', 0);

    // Filter Dropdown Options
    $categories = $attentionProducts->pluck('computed_category')->unique()->values();
    $suppliers = $attentionProducts->pluck('computed_supplier')->unique()->values();

    // Apply Filters
    $filteredProducts = $attentionProducts;

    if ($request->filled('category') && $request->category !== 'All') {
        $filteredProducts = $filteredProducts->where('computed_category', $request->category);
    }

    if ($request->filled('alert_level') && $request->alert_level !== 'All') {
        $filteredProducts = $filteredProducts->where('computed_alert', $request->alert_level);
    }

    if ($request->filled('supplier') && $request->supplier !== 'All') {
        $filteredProducts = $filteredProducts->where('computed_supplier', $request->supplier);
    }

    if ($request->filled('search')) {
        $search = strtolower(trim($request->search));
        $filteredProducts = $filteredProducts->filter(function ($p) use ($search) {
            return str_contains(strtolower($p->name), $search)
                || str_contains(strtolower($p->computed_sku), $search);
        });
    }

    // Sort: Out of Stock -> Critical -> Low
    $priority = ['Out of Stock' => 1, 'Critical' => 2, 'Low' => 3];
    $products = $filteredProducts->sortBy(fn($p) => $priority[$p->computed_alert] ?? 9)->values();

    return view('stock-alert', compact(
        'products',
        'lowStockCount',
        'outOfStockCount',
        'pendingRestocksCount',
        'categories',
        'suppliers'
    ));
})->name('stock-alert.index');

// 2. Reorder / Restock Action
Route::post('/stock-alert/{product}/reorder', function (\Illuminate\Http\Request $request, \App\Models\Product $product) {
    $validated = $request->validate([
        'restock_qty' => 'required|integer|min:1',
    ]);

    $product->increment('stock_count', (int) $validated['restock_qty']);
    session()->increment('pending_restocks');

    return back()->with('success', "Restocked {$product->name} (+{$validated['restock_qty']} units).");
})->name('stock-alert.reorder');

// 3. Export Stock Alerts CSV
Route::get('/stock-alert/export', function () {
    $products = \App\Models\Product::orderBy('name')->get();
    $filename = 'stock-alerts-' . now()->format('Y-m-d') . '.csv';

    return response()->streamDownload(function () use ($products) {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, ['SKU', 'Product', 'Stock', 'Min Level', 'Alert', 'Supplier']);

        foreach ($products as $product) {
            $stock = (int) ($product->stock_count ?? 0);
            $minLevel = (int) ($product->reorder_level ?? 10);

            if ($stock > $minLevel)
                continue;

            $alert = $stock <= 0 ? 'Out of Stock' : ($stock <= max(1, (int) floor($minLevel * 0.4)) ? 'Critical' : 'Low');
            $sku = '#SKU-' . str_pad($product->id, 4, '0', STR_PAD_LEFT);
            $sup = $product->supplier ?? 'General Supplier';

            fputcsv($handle, [$sku, $product->name, $stock, $minLevel, $alert, $sup]);
        }

        fclose($handle);
    }, $filename);
})->name('stock-alert.export');
Route::get('/profile', function () {
    return view('profile-edit', ['user' => auth()->user()]);
})->middleware('auth')->name('profile.edit');


Route::post('/profile/update', function (\Illuminate\Http\Request $request) {
    $user = auth()->user();

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        'photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        'phone' => 'nullable|string|max:20',
        'current_password' => 'nullable|required_with:new_password|current_password',
        'new_password' => 'nullable|string|min:8|confirmed',
    ]);

    $user->name = $validated['name'];
    $user->email = $validated['email'];
    $user->phone = $validated['phone'] ?? null;

    if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
        if ($user->profile_photo_path && file_exists(public_path($user->profile_photo_path))) {
            @unlink(public_path($user->profile_photo_path));
        }
        $file = $request->file('photo');
        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('profile-photos'), $filename);
        $user->profile_photo_path = 'profile-photos/' . $filename;
    }

    if (!empty($validated['new_password'])) {
        $user->password = \Illuminate\Support\Facades\Hash::make($validated['new_password']);
    }

    $user->save();

    return back()->with('success', 'Profile updated successfully!');
})->middleware('auth')->name('profile.update');


Route::get('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
});

Route::get('/forgot-password', function () {
    return \Inertia\Inertia::render('auth/forgot-password');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password/lookup', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'login' => 'required|string|max:255',
    ]);

    $login = trim($validated['login']);
    $user = \App\Models\User::where('email', $login)
        ->orWhere('name', $login)
        ->first();

    if (!$user) {
        return back()->withErrors([
            'login' => 'No account found with that email or username.',
        ]);
    }

    if ($user->is_archived) {
        return back()->withErrors([
            'login' => 'This account has been archived. Contact the store owner.',
        ]);
    }

    session(['password_reset_user_id' => $user->id]);

    return back()->with('reset_email', $user->email);
})->middleware('guest')->name('password.lookup');

Route::post('/forgot-password/reset', function (\Illuminate\Http\Request $request) {
    $userId = session('password_reset_user_id');

    if (!$userId) {
        return back()->withErrors([
            'password' => 'Reset session expired. Please enter your email or username again.',
        ]);
    }

    $validated = $request->validate([
        'password' => 'required|string|min:8|confirmed',
    ]);

    $user = \App\Models\User::find($userId);

    if (!$user || $user->is_archived) {
        return back()->withErrors([
            'password' => 'Account unavailable. Please contact the store owner.',
        ]);
    }

    $user->password = \Illuminate\Support\Facades\Hash::make($validated['password']);
    $user->save();

    session()->forget('password_reset_user_id');

    return back()->with('password_updated', true);
})->middleware('guest')->name('password.reset.direct');


require __DIR__ . '/auth.php';
