<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Billing;
use Illuminate\Support\Facades\DB;


class OrderController extends Controller
{
  public function store(Request $request)
{
    DB::beginTransaction();

    try {
        $order = Order::create([
            'user_id' => $request->user_id,
            'order_date' => now(),
            'status' => 'pending',
            'total_amount' => 0
        ]);

        $total = 0;

        foreach ($request->products as $item) {
            
            $product = Product::lockForUpdate()->findOrFail($item['product_id']);
            $qty = $item['quantity'];

            if ($product->stock < $qty) {
                return response()->json([
                    'error' => $product->name . ' out of stock'
                ], 400);
            }

            $product->decrement('stock', $qty);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'price' => $product->price
            ]);

            $total += $product->price * $qty;
        }

        $order->update(['total_amount' => $total]);

        Billing::create([
            'order_id' => $order->id,
            'payment_method' => $request->payment_method,
            'payment_status' => 'paid',
            'billing_address' => $request->billing_address,
            'amount' => $total
        ]);

        DB::commit();

        return response()->json(['message' => 'Order Created', 'order' => $order]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


public function index()
{
    $orders = Order::with('items.product', 'billing', 'user')->get();
    return response()->json($orders);
}

public function show($id)
{
    // dd($id);
    $order = Order::with('items.product', 'billing', 'user')->findOrFail($id);
    dd($order);
    return response()->json($order);
}

public function update(Request $request, $id)
{
    $order = Order::findOrFail($id);
    $order->update(['status' => $request->status]);

    return response()->json(['message' => 'Order Updated']);
}
public function destroy($id)
{
    $order = Order::findOrFail($id);
    $order->delete(); // order_items & billing deleted if cascade set

    return response()->json(['message' => 'Order Deleted']);
}


}
