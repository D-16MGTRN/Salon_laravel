<?php

namespace App\Http\Controllers;

use App\Models\GcashAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GcashAccountController extends Controller
{
    public function edit(): View
    {
        return view('admin.gcash', ['account' => GcashAccount::first()]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (is_string($request->input('number'))) {
            $request->merge(['number' => preg_replace('/[\s-]+/', '', $request->input('number'))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'qr' => ['nullable', 'image', 'max:4096'],
        ], ['number.regex' => 'Enter the 11-digit GCash number, starting with 09.']);

        $account = GcashAccount::firstOrNew();
        $account->fill(['name' => $data['name'], 'number' => $data['number']]);
        if ($request->hasFile('qr')) {
            if ($account->qr_path) {
                Storage::disk('public')->delete($account->qr_path);
            }
            $account->qr_path = $request->file('qr')->store('gcash', 'public');
        }
        $account->save();

        return back()->with('success', 'GCash details saved. Customers will see them when they book.');
    }
}
