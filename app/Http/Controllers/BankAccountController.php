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
        $data = $request->validate(['name' => ['required', 'string', 'max:100']], ['name.required' => 'Enter the bank name.']);
        $account = $accounts->openBankAccount($data['name']);

        return response()->json(['bank' => [
            'id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'type' => $account->kindLabel(),
        ]], 201);
    }
}
