<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MembershipController extends Controller
{
    public function plans()
    {
        if (!Auth::check()) return redirect()->route('login');
        $plans = SubscriptionPlan::orderBy('price')->get();
        return view('membership.plans', compact('plans'));
    }

    public function subscribe(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');

        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'payment_proof' => 'required|image|max:2048',
        ]);

        $plan = SubscriptionPlan::findOrFail($request->plan_id);
        $path = $request->file('payment_proof')->store('proofs', 'public');

        Transaction::create([
            'user_id' => Auth::id(),
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'payment_proof_url' => 'storage/' . $path,
            'status' => 'pending',
        ]);

        return redirect()->route('plans')->with('success', 'Bukti pembayaran berhasil dikirim (Status: Pending).');
    }
}