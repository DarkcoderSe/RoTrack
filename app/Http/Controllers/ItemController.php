<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\PriceSnapshot;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ItemController extends Controller
{
    /**
     * Display user's collection of limited items.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $query = PortfolioItem::where('user_id', $user->id)
            ->where('quantity', '>', 0);

        // Search
        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Sorting
        $sort = $request->input('sort', 'rap');
        $direction = $request->input('direction', 'desc');

        match ($sort) {
            'name' => $query->orderBy('name', $direction),
            'quantity' => $query->orderBy('quantity', $direction),
            'rap' => $query->orderBy('rap', $direction),
            default => $query->orderBy('rap', 'desc'),
        };

        return Inertia::render('Portfolio/Items', [
            'items' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['search', 'sort', 'direction']),
        ]);
    }

    /**
     * Display details for a single item.
     */
    public function show(Request $request, string $assetId): Response
    {
        $user = $request->user();
        $item = PortfolioItem::where('user_id', $user->id)
            ->where('roblox_item_id', $assetId)
            ->firstOrFail();

        $history = PriceSnapshot::where('user_id', $user->id)
            ->where('roblox_item_id', $assetId)
            ->where('recorded_at', '>=', now()->subDays(90))
            ->orderBy('recorded_at', 'asc')
            ->get(['recorded_at as date', 'rap as value']);

        return Inertia::render('Portfolio/ItemDetail', [
            'item' => $item,
            'history' => $history,
        ]);
    }
}
