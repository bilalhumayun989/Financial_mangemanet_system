<?php

namespace App\Http\Controllers;

use App\Accounting\ChartAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BankAccountController extends Controller
{
    /**
     * The + popup on Cash Payment and Cash Receipt adds a bank without leaving the page.
     */
    public function store(Request $request, ChartAccountService $accounts): JsonResponse
    {
        $request->merge(['name' => Str::squish((string) $request->input('name'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_code' => ['nullable', 'regex:/^[1-9][0-9]{3,4}$/'],
        ], ['name.required' => 'Enter the bank name.', 'account_code.regex' => 'The code must be 4 or 5 digits.']);
        $account = $accounts->openBankAccount($data['name'], $data['account_code'] ?? null);

        return response()->json(['bank' => [
            'id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'type' => $account->kindLabel(),
        ], 'next_code' => $accounts->nextBankCode()], 201);
    }
}
