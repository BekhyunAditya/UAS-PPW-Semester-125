<?php

namespace App\Http\Controllers;

use App\Models\JenisOlahraga;
use App\Models\Lapangan;
use Illuminate\Http\Request;

class LapanganController extends Controller
{

    public function index()
    {
        $lapangan = Lapangan::with('jenisOlahraga')->orderBy('nama_lapangan')->get();

        return view('lapangan.index', compact('lapangan'));
    }

    public function create()
    {
        $jenisOlahraga = JenisOlahraga::orderBy('nama_jenis')->get();

        return view('lapangan.create', compact('jenisOlahraga'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_lapangan' => 'required|string|max:5|unique:lapangan,id_lapangan',
            'nama_lapangan' => 'required|string|max:50',
            'id_jenis' => 'required|exists:jenis_olahraga,id_jenis',
            'harga_per_jam' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:tersedia,tidak_tersedia',
        ]);

        Lapangan::create($data);

        return redirect()->route('lapangan.index')
            ->with('sukses', 'Lapangan berhasil ditambahkan.');
    }

    public function show(Lapangan $lapangan)
    {
        $lapangan->load(['jenisOlahraga', 'booking.user']);

        return view('lapangan.show', compact('lapangan'));
    }

    public function edit(Lapangan $lapangan)
    {
        $jenisOlahraga = JenisOlahraga::orderBy('nama_jenis')->get();

        return view('lapangan.edit', compact('lapangan', 'jenisOlahraga'));
    }

    public function update(Request $request, Lapangan $lapangan)
    {
        $data = $request->validate([
            'nama_lapangan' => 'required|string|max:50',
            'id_jenis' => 'required|exists:jenis_olahraga,id_jenis',
            'harga_per_jam' => 'required|integer|min:0',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:tersedia,tidak_tersedia',
        ]);

        $lapangan->update($data);

        return redirect()->route('lapangan.index')
            ->with('sukses', 'Lapangan berhasil diubah.');
    }

    public function destroy(Lapangan $lapangan)
    {
        if ($lapangan->booking()->exists()) {
            return redirect()->route('lapangan.index')
                ->with('gagal', 'Lapangan tidak bisa dihapus karena masih punya booking.');
        }

        $lapangan->delete();

        return redirect()->route('lapangan.index')
            ->with('sukses', 'Lapangan berhasil dihapus.');
    }
}
