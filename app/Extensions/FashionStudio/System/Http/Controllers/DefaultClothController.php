<?php

declare(strict_types=1);

namespace App\Extensions\FashionStudio\System\Http\Controllers;

use App\Extensions\FashionStudio\System\Models\DemoCloth;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DefaultClothController extends Controller
{
    private function checkAccess(): bool
    {
        return Auth::user()?->isSuperAdmin() ?? false;
    }

    public function index(): View
    {
        if (! $this->checkAccess()) {
            abort(404, 'Page not found');
        }

        DemoCloth::ensureTable();

        $clothes = DemoCloth::orderBy('rank')->get();

        return view('fashion-studio::default-clothes', compact('clothes'));
    }

    public function updateRank(Request $request): JsonResponse
    {
        if (! $this->checkAccess()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        try {
            $request->validate([
                'ranks'        => 'required|array',
                'ranks.*.id'   => 'required|integer',
                'ranks.*.rank' => 'required|integer',
            ]);

            foreach ($request->ranks as $item) {
                DemoCloth::where('id', $item['id'])->update(['rank' => $item['rank']]);
            }

            return response()->json(['success' => true, 'message' => 'Order saved!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function saveCustomCloth(Request $request): JsonResponse
    {
        if (! $this->checkAccess()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'image'    => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        try {
            DemoCloth::ensureTable();

            $file = $request->file('image');
            $directory = public_path('fashion-studio/demo-clothes');

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $filename = 'cloth_' . time() . '_' . Str::random(10) . '.' . $file->extension();
            $file->move($directory, $filename);

            DemoCloth::create([
                'name'      => $request->name,
                'category'  => $request->category,
                'image_url' => '/fashion-studio/demo-clothes/' . $filename,
                'rank'      => ((int) DemoCloth::max('rank')) + 1,
            ]);

            return response()->json(['success' => true, 'message' => 'Demo cloth created successfully!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // The image file is kept: wardrobes that already received this demo cloth still use it.
    public function deleteStaticCloth(int $id): JsonResponse
    {
        if (! $this->checkAccess()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        DemoCloth::where('id', $id)->delete();

        return response()->json(['success' => true, 'message' => 'Demo cloth deleted!']);
    }
}
