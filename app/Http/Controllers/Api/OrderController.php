<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Cart;
use Illuminate\Support\Facades\DB;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->orders()->with('items.product')->orderBy('created_at', 'desc')->get();
    }

    public function allOrders()
    {
        return Order::with(['user', 'items.product'])->orderBy('created_at', 'desc')->get();
    }

    public function show(Request $request, $id)
    {
        $order = Order::where('user_id', $request->user()->id)->with('items.product')->findOrFail($id);
        return $order;
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $itemsRequest = $request->input('items');
        if (is_string($itemsRequest)) {
            $itemsRequest = json_decode($itemsRequest, true);
        }
        $paymentMethod = $request->input('payment_method', 'cash');
        $phoneNumber = $request->input('phone_number');
        $paymentProofPath = null;

        if ($request->hasFile('payment_proof')) {
            try {
                $file = $request->file('payment_proof');
                if ($file->isValid()) {
                    // Utilisation directe du SDK pour éviter l'erreur de macro
                    $result = cloudinary()->uploadApi()->upload($file->getRealPath());
                    $paymentProofPath = $result['secure_url'];
                }
            } catch (\Exception $e) {
                return response()->json(['message' => "Erreur Cloudinary Proof: " . $e->getMessage()], 500);
            }
        }

        return DB::transaction(function () use ($user, $itemsRequest, $paymentMethod, $phoneNumber, $paymentProofPath) {
            $orderItemsData = [];
            $total = 0;

            if ($itemsRequest && is_array($itemsRequest)) {
                foreach ($itemsRequest as $item) {
                    $product = \App\Models\Product::find($item['id']);
                    if (!$product) {
                        return response()->json(['message' => "Produit ID {$item['id']} non trouvé"], 404);
                    }

                    if ($product->stock < $item['quantity']) {
                        return response()->json(['message' => "Stock insuffisant pour le produit: {$product->name}"], 400);
                    }

                    $total += $product->price * $item['quantity'];
                    $orderItemsData[] = [
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'price' => $product->price
                    ];
                }
            } else {
                $cartItems = Cart::where('user_id', $user->id)->with('product')->get();
                if ($cartItems->isEmpty()) {
                    return response()->json(['message' => 'Votre panier est vide'], 400);
                }
                foreach ($cartItems as $item) {
                    if ($item->product->stock < $item->quantity) {
                        return response()->json(['message' => "Stock insuffisant pour le produit: {$item->product->name}"], 400);
                    }
                    $total += $item->product->price * $item->quantity;
                    $orderItemsData[] = [
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'price' => $item->product->price
                    ];
                }
                Cart::where('user_id', $user->id)->delete();
            }

            $order = Order::create([
                'user_id' => $user->id,
                'total_price' => $total,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'phone_number' => $phoneNumber,
                'payment_proof' => $paymentProofPath
            ]);

            foreach ($orderItemsData as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price']
                ]);

                $product = \App\Models\Product::find($itemData['product_id']);
                if ($product && $product->stock >= $itemData['quantity']) {
                    $product->stock -= $itemData['quantity'];
                    $product->save();
                }
            }

            return response()->json([
                'message' => 'Commande créée avec succès',
                'order' => $order->load('items.product')
            ], 201);
        });
    }

    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $status = $request->input('status');

        $allowedStatuses = ['pending', 'paid', 'shipped', 'completed', 'cancelled'];
        if (!in_array($status, $allowedStatuses)) {
            return response()->json(['message' => 'Statut invalide'], 400);
        }

        // Si on annule, on remet le stock
        if ($status === 'cancelled' && $order->status !== 'cancelled') {
            foreach ($order->items as $item) {
                $product = $item->product;
                if ($product) {
                    $product->stock += $item->quantity;
                    $product->save();
                }
            }
        }

        $order->status = $status;
        $order->save();

        return response()->json([
            'message' => 'Statut de la commande mis à jour',
            'order' => $order
        ]);
    }
}
