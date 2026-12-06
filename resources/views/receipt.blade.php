<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $order->order_number ?? '#ORD-' . $order->id }}</title>
    @if(app()->environment('local'))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                padding: 0 !important;
            }

            .receipt-card {
                box-shadow: none !important;
                border: none !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>

<body class="bg-slate-100 min-h-screen py-8 px-4 font-mono text-slate-900">

    <!-- Action Bar (Hidden When Printing) -->
    <div class="no-print max-w-sm mx-auto mb-4 flex justify-between items-center gap-3">
        <a href="{{ route('sales.index') }}"
            class="px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-sans font-bold text-slate-700 hover:bg-slate-50">
            ← Back to Sales
        </a>
        <button type="button" onclick="window.print()" style="background-color: #165334; color: #ffffff;"
            class="px-5 py-2.5 rounded-xl text-xs font-sans font-bold shadow-sm hover:opacity-95 cursor-pointer">
            Print Receipt
        </button>
    </div>

    <!-- Printable Receipt Card -->
    <div
        class="receipt-card max-w-sm mx-auto bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4 text-xs">

        <!-- Store Header (Pulled from Settings) -->
        <div class="text-center border-b border-dashed border-slate-300 pb-4 space-y-1">
            <h1 class="text-base font-extrabold uppercase tracking-wide">
                {{ $setting->store_name ?? 'Gano Grocery Store' }}
            </h1>
            @if(!empty($setting->store_address))
                <p class="text-[11px] text-slate-600">{{ $setting->store_address }}</p>
            @endif
            @if(!empty($setting->contact_number))
                <p class="text-[11px] text-slate-600">Tel: {{ $setting->contact_number }}</p>
            @endif
        </div>

        <!-- Order Metadata (Easy for Cashier Manual Copy) -->
        <div class="border-b border-dashed border-slate-300 pb-3 space-y-1 text-[11px]">
            <div class="flex justify-between">
                <span class="text-slate-500">Order ID:</span>
                <span class="font-bold">{{ $order->order_number ?? '#ORD-' . $order->id }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Date:</span>
                <span>{{ $order->created_at?->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Customer:</span>
                <span class="font-bold">{{ $order->customer_name ?? 'Walk-in' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Status:</span>
                <span>{{ $order->status ?? 'Completed' }}</span>
            </div>
        </div>

        <!-- Itemized Products -->
        <div class="border-b border-dashed border-slate-300 pb-3 space-y-2">
            <div class="flex justify-between font-bold text-[11px] text-slate-500 uppercase">
                <span>Item</span>
                <span>Amount</span>
            </div>

            @php
                $items = is_array($order->items) ? $order->items : json_decode($order->items ?? '[]', true);
            @endphp

            @forelse($items as $item)
                @php
                    $qty = intval($item['quantity'] ?? 1);
                    $price = floatval($item['price'] ?? 0);
                    $lineTotal = $qty * $price;
                @endphp
                <div class="flex justify-between items-start">
                    <div>
                        <p class="font-bold">{{ $item['name'] ?? 'Item' }}</p>
                        <p class="text-[11px] text-slate-500">{{ $qty }} x ₱{{ number_format($price, 2) }}</p>
                    </div>
                    <span class="font-bold">₱{{ number_format($lineTotal, 2) }}</span>
                </div>
            @empty
                <div class="flex justify-between">
                    <span>Store Purchase</span>
                    <span class="font-bold">₱{{ number_format($totalAmount, 2) }}</span>
                </div>
            @endforelse
        </div>

        <!-- Totals & VAT Breakdown -->
        <div class="border-b border-dashed border-slate-300 pb-3 space-y-1 text-[11px]">
            <div class="flex justify-between text-slate-600">
                <span>VATable Sales:</span>
                <span>₱{{ number_format($vatableSales, 2) }}</span>
            </div>
            <div class="flex justify-between text-slate-600">
                <span>VAT ({{ number_format($vatRate, 0) }}%):</span>
                <span>₱{{ number_format($vatAmount, 2) }}</span>
            </div>
            <div class="flex justify-between text-sm font-extrabold pt-2 text-slate-900">
                <span>TOTAL:</span>
                <span>₱{{ number_format($totalAmount, 2) }}</span>
            </div>
        </div>

        <!-- Custom Footer Message from Settings -->
        <div class="text-center pt-1 space-y-1 text-[11px] text-slate-600">
            <p class="font-bold">{{ $setting->receipt_footer ?? 'Thank you for shopping with us!' }}</p>
            <p class="text-[10px] text-slate-400">Keep this receipt reference for returns.</p>
        </div>

    </div>

</body>

</html>