<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveSkincareItemRequest;
use App\Models\SkincareItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SkincareItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->skincareItems()
            ->withCount('logItems')
            ->orderByRaw('archived_at is not null')
            ->orderBy('item_name')
            ->get();

        return view('skincare_items.index', [
            'items' => $items,
        ]);
    }

    public function create(): View
    {
        return view('skincare_items.form', [
            'item' => null,
        ]);
    }

    public function store(SaveSkincareItemRequest $request): RedirectResponse
    {
        $request->user()->skincareItems()->create($request->validated());

        return redirect()
            ->route('skincare-items.index')
            ->with('success', 'スキンケア用品を登録しました。');
    }

    public function edit(Request $request, SkincareItem $skincareItem): View
    {
        $this->ensureOwner($request, $skincareItem);

        return view('skincare_items.form', [
            'item' => $skincareItem,
        ]);
    }

    public function update(SaveSkincareItemRequest $request, SkincareItem $skincareItem): RedirectResponse
    {
        $this->ensureOwner($request, $skincareItem);
        $skincareItem->update($request->validated());

        return redirect()
            ->route('skincare-items.index')
            ->with('success', 'スキンケア用品を更新しました。');
    }

    public function archive(Request $request, SkincareItem $skincareItem): RedirectResponse
    {
        $this->ensureOwner($request, $skincareItem);
        $skincareItem->update(['archived_at' => now()]);

        return back()->with('success', '用品を使用停止にしました。過去の使用履歴は残っています。');
    }

    public function unarchive(Request $request, SkincareItem $skincareItem): RedirectResponse
    {
        $this->ensureOwner($request, $skincareItem);
        $skincareItem->update(['archived_at' => null]);

        return back()->with('success', '用品の使用を再開しました。');
    }

    public function destroy(Request $request, SkincareItem $skincareItem): RedirectResponse
    {
        $this->ensureOwner($request, $skincareItem);

        if ($skincareItem->logItems()->exists()) {
            return back()->withErrors([
                'item' => '使用履歴があるため削除できません。使用停止にしてください。',
            ]);
        }

        $skincareItem->delete();

        return redirect()
            ->route('skincare-items.index')
            ->with('success', 'スキンケア用品を削除しました。');
    }

    private function ensureOwner(Request $request, SkincareItem $skincareItem): void
    {
        abort_unless($skincareItem->user_id === $request->user()->id, 404);
    }
}
