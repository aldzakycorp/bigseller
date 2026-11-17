<?php

namespace App\Http\Controllers;

use App\Models\HppEntry;
use App\Services\OrderCalculator;
use App\Support\DefaultData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HppController extends Controller
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function index()
    {
        $entries = HppEntry::query()->orderBy('model')->orderBy('id')->get();

        $grouped = $entries->groupBy('model');

        return view('hpp', [
            'entries' => $entries,
            'grouped' => $grouped,
            'totalEntries' => $entries->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'model' => ['required', 'string', 'max:100'],
            'size' => ['required', 'string', 'max:30'],
            'hpp' => ['required', 'numeric', 'gt:0'],
        ]);

        $model = trim($data['model']);
        $size = strtoupper(trim($data['size']));

        $existing = HppEntry::query()
            ->whereRaw('LOWER(model) = ?', [strtolower($model)])
            ->whereRaw('UPPER(size) = ?', [$size])
            ->first();

        if ($existing) {
            $existing->hpp = $data['hpp'];
            $existing->save();
            $message = "HPP {$model} ({$size}) berhasil diperbarui.";
        } else {
            HppEntry::query()->create([
                'model' => $model,
                'size' => $size,
                'hpp' => $data['hpp'],
            ]);
            $message = "Model {$model} ({$size}) berhasil ditambahkan ke Database.";
        }

        $this->calculator->recalculate();

        return back()->with('success', $message);
    }

    public function update(Request $request, HppEntry $hpp)
    {
        $data = $request->validate([
            'hpp' => ['required', 'numeric', 'min:0'],
        ]);

        $hpp->hpp = $data['hpp'];
        $hpp->save();

        $this->calculator->recalculate();

        return response()->json(['ok' => true, 'hpp' => $hpp->hpp]);
    }

    public function destroy(HppEntry $hpp)
    {
        $label = $hpp->model.' - '.$hpp->size;
        $hpp->delete();

        $this->calculator->recalculate();

        return back()->with('success', "HPP {$label} dihapus.");
    }

    public function reset()
    {
        $userId = (int) Auth::id();

        DB::transaction(function () use ($userId) {
            HppEntry::query()->withoutGlobalScope('user')->where('user_id', $userId)->delete();
            HppEntry::query()->insert(array_map(
                fn ($row) => $row + ['user_id' => $userId, 'created_at' => now(), 'updated_at' => now()],
                DefaultData::hpp()
            ));
        });

        $this->calculator->recalculate($userId);

        return back()->with('success', 'Database HPP berhasil direset ke nilai bawaan Excel.');
    }
}
