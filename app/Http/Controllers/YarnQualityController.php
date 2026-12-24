<?php

namespace App\Http\Controllers;

use App\Accounting\YarnQualityCatalog;
use App\Models\BusinessEntry;
use App\Models\YarnQuality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class YarnQualityController extends Controller
{
    public function index(): View
    {
        return view('accounts.yarn-qualities', [
            'qualities' => YarnQuality::query()->withCount('businessEntries')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            YarnQuality::query()->create($this->validated($request));
        });

        return redirect()->route('yarn-qualities.index')->with('success', 'Yarn quality and SKU saved.');
    }

    public function update(Request $request, YarnQuality $yarnQuality): RedirectResponse
    {
        DB::transaction(function () use ($request, $yarnQuality): void {
            $quality = YarnQuality::query()->lockForUpdate()->findOrFail($yarnQuality->id);
            $data = $this->validated($request, $quality);

            BusinessEntry::query()->where('quality_code', $quality->sku)->update([
                'quality_code' => $data['sku'],
                'yarn_type' => $data['name'],
            ]);
            $quality->update($data);
        });

        return redirect()->route('yarn-qualities.index')->with('success', 'Yarn quality and SKU updated.');
    }

    /**
     * @return array{sku: string, name: string, name_key: string, is_active: bool}
     */
    private function validated(Request $request, ?YarnQuality $quality = null): array
    {
        $name = YarnQualityCatalog::normalizeName((string) $request->input('name'));
        $sku = YarnQualityCatalog::normalizeSku((string) $request->input('sku'));
        $request->merge([
            'name' => $name,
            'name_key' => mb_strtolower($name),
            'sku' => $sku,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_key' => ['required', Rule::unique('yarn_qualities', 'name_key')->ignore($quality)],
            'sku' => ['required', 'string', 'max:40', Rule::unique('yarn_qualities', 'sku')->ignore($quality)],
        ]);
        $data['is_active'] = true;

        return $data;
    }
}
