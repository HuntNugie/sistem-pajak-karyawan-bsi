<?php

namespace App\Http\Controllers;

use App\Http\Requests\JabatanRequest;
use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $tunjanganFilter = $request->input('tunjangan', '');

        $jabatanList = Jabatan::query()
            ->withCount('karyawan')
            ->when($search !== '', fn ($q) => $q->where('nama_jabatan', 'like', "%{$search}%"))
            ->when($tunjanganFilter === 'ada', fn ($q) => $q->where('tunjangan_jabatan', '>', 0))
            ->when($tunjanganFilter === 'nol', fn ($q) => $q->where('tunjangan_jabatan', '=', 0))
            ->orderBy('id_jabatan')
            ->paginate(10)
            ->withQueryString();

        return view('jabatan.index', compact('jabatanList', 'search', 'tunjanganFilter'));
    }

    public function create(): View
    {
        return view('jabatan.create');
    }

    public function store(JabatanRequest $request): RedirectResponse
    {
        Jabatan::create($request->validated());

        return redirect()
            ->route('jabatan.index')
            ->with('success', 'Data jabatan berhasil ditambahkan.');
    }

    public function edit(Jabatan $jabatan): View
    {
        return view('jabatan.edit', compact('jabatan'));
    }

    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()
            ->route('jabatan.index')
            ->with('success', 'Data jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        if ($jabatan->karyawan()->exists()) {
            return redirect()
                ->route('jabatan.index')
                ->with('error', 'Jabatan tidak dapat dihapus karena masih digunakan oleh data karyawan.');
        }

        $jabatan->delete();

        return redirect()
            ->route('jabatan.index')
            ->with('success', 'Data jabatan berhasil dihapus.');
    }
}
