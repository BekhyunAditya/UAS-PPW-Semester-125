<?php
namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    public function store(Request $request)
    {
        $v = $request->validate([
            'label'   => 'required|string|max:100',
            'phone'   => 'required|string|max:20',
            'address' => 'required|string',
        ]);
        $uid = Auth::id();
        $primary = $request->boolean('is_primary') || Address::where('id_user', $uid)->count() === 0;

        if ($primary) Address::where('id_user', $uid)->update(['is_primary' => false]);

        Address::create([
            'id_user' => $uid, 'label' => $v['label'], 'recipient' => Auth::user()->name,
            'phone' => $v['phone'], 'address' => $v['address'], 'shipping' => 15000,
            'is_primary' => $primary,
        ]);
        return redirect()->route('profile', ['tab' => 'alamat'])->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $uid = Auth::id();
        $addr = Address::where('id_user', $uid)->findOrFail($id);

        $v = $request->validate([
            'label'   => 'required|string|max:100',
            'phone'   => 'required|string|max:20',
            'address' => 'required|string',
        ]);
        $primary = $request->boolean('is_primary');
        if ($primary) Address::where('id_user', $uid)->update(['is_primary' => false]);

        $addr->update([
            'label' => $v['label'], 'phone' => $v['phone'],
            'address' => $v['address'], 'is_primary' => $primary,
        ]);
        return redirect()->route('profile', ['tab' => 'alamat'])->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $uid = Auth::id();
        $addr = Address::where('id_user', $uid)->findOrFail($id);
        $wasPrimary = $addr->is_primary;
        $addr->delete();

        if ($wasPrimary) {
            $first = Address::where('id_user', $uid)->first();
            if ($first) { $first->is_primary = true; $first->save(); }
        }
        return redirect()->route('profile', ['tab' => 'alamat'])->with('success', 'Alamat dihapus.');
    }
}