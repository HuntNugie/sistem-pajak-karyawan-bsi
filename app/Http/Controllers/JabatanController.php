<?php

namespace App\Http\Controllers;

use App\Http\Requests\JabatanRequest;
use App\Models\Jabatan;
use Illuminate\Database\QueryException;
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
        $redirect = redirect()->route('jabatan.index');
        $pesanDigunakan = 'Jabatan tidak dapat dihapus karena masih digunakan oleh karyawan.';

        if ($jabatan->karyawan()->exists()) {
            return $redirect->with('error', $pesanDigunakan);
        }

        try {
            $jabatan->delete();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451
                || ! str_contains($exception->errorInfo[2] ?? '', '`karyawan_id_jabatan_foreign`')) {
                throw $exception;
            }

            return $redirect->with('error', $pesanDigunakan);
        }

        return $redirect->with('success', 'Data jabatan berhasil dihapus.');
    }
}
