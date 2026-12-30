<?php

namespace App\Http\Controllers;

use App\Models\TrashItem;
use App\Services\Trash;
use Illuminate\Http\Request;
use RuntimeException;

/** Geri dönüşüm kutusu. Web sayfası ve mobil uygulama (JSON) aynı uçları kullanır. */
class TrashController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $filters = $request->validate(['type' => 'nullable|string|max:100', 'search' => 'nullable|string|max:100']);
        $search = trim($filters['search'] ?? '');

        $items = Trash::visible($request->user())->with('deletedBy:id,name')->select(['id', 'company_id', 'model_type', 'model_id', 'title', 'is_soft', 'deleted_by', 'created_at'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('model_type', 'like', '%'.addcslashes(class_basename($type), '%_')))
            ->when($search !== '', fn ($q) => $q->whereRaw("REPLACE(title, ' ', '') LIKE ?", ['%'.str_replace(' ', '', addcslashes($search, '%_\\')).'%']))
            ->latest('created_at')->latest('id')->paginate(50)->withQueryString();
        $types = Trash::visible($request->user())->selectRaw('model_type, count(*) as total')->groupBy('model_type')->orderByDesc('total')->toBase()->get()
            ->map(fn ($row) => ['key' => class_basename($row->model_type), 'label' => config('trash.types')[$row->model_type]['label'], 'count' => (int) $row->total]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => [
                'types' => $types,
                'items' => $items->getCollection()->map(fn (TrashItem $item) => $this->summary($item)),
                'has_more' => $items->hasMorePages(),
            ]]);
        }

        return view('trash.index', compact('items', 'types', 'filters'));
    }

    public function show(Request $request, int $item)
    {
        $item = $this->find($request, $item);
        $details = Trash::describe($item);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'data' => $this->summary($item) + $details])
            : view('trash.show', compact('item', 'details'));
    }

    public function restore(Request $request, int $item)
    {
        $item = $this->find($request, $item);
        try {
            Trash::restore($item);
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 422)
                : redirect()->route('trash.index')->with('error', $e->getMessage());
        }
        $message = "{$item->title} geri getirildi.";

        return $request->expectsJson() ? response()->json(['success' => true, 'message' => $message]) : redirect()->route('trash.index')->with('success', $message);
    }

    private function find(Request $request, int $id): TrashItem
    {
        $this->allow($request);

        return Trash::visible($request->user())->with('deletedBy:id,name')->findOrFail($id);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('trash.view'), 403, 'Geri dönüşüm kutusunu görme yetkiniz yok.');
    }

    private function summary(TrashItem $item): array
    {
        return [
            'id' => $item->id, 'type' => class_basename($item->model_type), 'label' => $item->type()['label'], 'icon' => asset('assets/emoji/'.$item->type()['icon'].'.webp'),
            'title' => $item->title, 'deleted_by' => $item->deletedBy?->name, 'deleted_at' => $item->created_at->format('d.m.Y H:i'),
        ];
    }
}
