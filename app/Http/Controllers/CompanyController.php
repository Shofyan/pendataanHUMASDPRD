<?php

namespace App\Http\Controllers;

use App\Models\AdvertisingPlan;
use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $query = Company::query();

        if ($request->filled('search')) {
            $query->where('nama_perusahaan', 'like', '%' . $request->search . '%');
        }

        $companies = $query->orderBy('nama_perusahaan')->paginate(15)->withQueryString();

        return view('companies.index', compact('companies'));
    }

    public function create()
    {
        return view('companies.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'pic_nama' => 'nullable|string|max:255',
            'pic_kontak' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string',
        ]);

        Company::create($validated);

        return redirect()->route('companies.index')->with('success', 'Perusahaan baru berhasil ditambahkan.');
    }

    public function edit(Company $company)
    {
        return view('companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'nama_perusahaan' => 'required|string|max:255',
            'pic_nama' => 'nullable|string|max:255',
            'pic_kontak' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'alamat' => 'nullable|string',
        ]);

        $company->update($validated);

        return redirect()->route('companies.index')->with('success', 'Data perusahaan berhasil diperbarui.');
    }

    public function destroy(Company $company)
    {
        // Kuota milik perusahaan ini ikut dihapus (harus sebelum perusahaannya dihapus)
        AdvertisingPlan::where('company_id', $company->id)->get()->each->delete();

        $company->delete();

        return redirect()->route('companies.index')->with('success', 'Perusahaan beserta kuotanya berhasil dihapus.');
    }
}