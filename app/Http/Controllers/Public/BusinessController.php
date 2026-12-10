<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use Illuminate\Http\Request;

class BusinessController extends Controller
{
    public function index(Request $request)
    {
        return $this->directory($request);
    }

    public function show(Business $business)
    {
        if ($business->status !== 'approved') {
            abort(404);
        }

        $business->load(['categories', 'locations', 'events' => function ($query) {
            $query->approved()->upcoming()->orderBy('event_date')->limit(5);
        }]);

        return view('businesses.show', compact('business'));
    }

    public function category(Request $request, BusinessCategory $category)
    {
        return $this->directory($request, $category);
    }

    /**
     * The directory grid: featured listings first, then A to Z, optionally
     * narrowed to a category and/or a search term (?q=).
     */
    protected function directory(Request $request, ?BusinessCategory $category = null)
    {
        $search = trim(mb_substr((string) $request->query('q', ''), 0, 100));

        $businesses = Business::approved()
            ->when($category, fn ($query) => $query->whereHas('categories', function ($query) use ($category) {
                $query->where('business_categories.id', $category->id);
            }))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('categories', fn ($q) => $q->where('name', 'like', $like))
                        ->orWhereHas('locations', fn ($q) => $q->where('address', 'like', $like));
                });
            })
            ->with(['categories', 'locations', 'primaryLocation'])
            ->featuredFirst()
            ->paginate(24)
            ->withQueryString();

        $categories = BusinessCategory::orderBy('name')->get();

        return view('businesses.index', compact('businesses', 'categories', 'category', 'search'));
    }
}
