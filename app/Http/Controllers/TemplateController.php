<?php

namespace App\Http\Controllers;

use App\Models\EventCategory;
use App\Models\InvitationTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $category = EventCategory::findBySlug((string) $request->query('category', ''));

        $templates = InvitationTemplate::query()
            ->catalog()
            ->when($category, fn ($query) => $query->where('category', $category->slug))
            ->matchingSearch($request->string('q')->toString())
            ->orderedForGallery()
            ->get();

        return view('templates.index', [
            'templates' => $templates,
            'categories' => EventCategory::options(),
            'activeCategory' => $category,
            'search' => trim($request->string('q')->toString()),
        ]);
    }
}
