<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\QueryException;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()->withCount(['polls as poll_total' => fn ($q) => $q->withTrashed()])->orderBy('title')->paginate(20);
        return view('admin.categories.index', ['categories' => $categories]);
    }
    public function create() { return view('admin.categories.form', ['category' => new Category]); }
    public function store(SaveCategoryRequest $request)
    {
        $title = trim($request->validated('title'));
        try { Category::create(['title' => $title, 'title_key' => mb_strtolower($title)]); }
        catch (QueryException) { return back()->withInput()->withErrors(['title' => 'Категория с таким названием уже существует.']); }
        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }
    public function edit(Category $category) { return view('admin.categories.form', compact('category')); }
    public function update(SaveCategoryRequest $request, Category $category)
    {
        $title = trim($request->validated('title'));
        try { $category->update(['title' => $title, 'title_key' => mb_strtolower($title)]); }
        catch (QueryException) { return back()->withInput()->withErrors(['title' => 'Категория с таким названием уже существует.']); }
        return redirect()->route('admin.categories.index')->with('success', 'Категория обновлена.');
    }
    public function destroy(Category $category)
    {
        $count = Poll::withTrashed()->where('category_id', $category->id)->count();
        if ($count) return back()->with('error', "Нельзя удалить: в категории {$count} опросов, включая удалённые.");
        try { $category->delete(); }
        catch (QueryException) { return back()->with('error', 'Нельзя удалить категорию: она используется опросами.'); }
        return back()->with('success', 'Категория удалена.');
    }
}
