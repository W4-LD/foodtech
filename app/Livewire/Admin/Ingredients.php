<?php

namespace App\Livewire\Admin;

use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Services\Ordering\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.staff')]
#[Title('Ingredients & stock')]
class Ingredients extends Component
{
    use \App\Livewire\Concerns\EditsTranslations, WithFileUploads;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public ?int $category = null;

    public bool $showForm = false;

    public ?int $editingId = null;

    public array $form = [];

    public $image = null;

    public function blank(): array
    {
        return [
            'name' => '', 'ingredient_category_id' => IngredientCategory::query()->orderBy('sort_order')->value('id'), 'new_category' => '',
            'description' => '', 'unit' => 'g', 'grams_per_piece' => null, 'price' => 0, 'calories' => 0, 'protein' => 0, 'carbs' => 0, 'fat' => 0,
            'default_amount' => 100, 'min_amount' => 50, 'max_amount' => 300, 'step' => 10, 'is_active' => true, 'sort_order' => 0,
            'stock' => 0, 'low_stock_threshold' => 0, 'image_path' => null,
            'tr' => $this->translationsOf(null, ['name', 'description']),
        ];
    }

    public function create(): void
    {
        $this->editingId = null;
        $this->form = $this->blank();
        $this->image = null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $i = Ingredient::query()->with('stock')->findOrFail($id);
        $this->editingId = $i->id;
        $this->form = [
            'name' => $i->name, 'ingredient_category_id' => $i->ingredient_category_id, 'new_category' => '', 'description' => (string) $i->description,
            'unit' => $i->unit, 'grams_per_piece' => $i->grams_per_piece, 'price' => $i->price_cents / 100,
            'calories' => (float) $i->calories, 'protein' => (float) $i->protein, 'carbs' => (float) $i->carbs, 'fat' => (float) $i->fat,
            'default_amount' => (float) $i->default_amount, 'min_amount' => (float) $i->min_amount, 'max_amount' => (float) $i->max_amount, 'step' => (float) $i->step,
            'is_active' => $i->is_active, 'sort_order' => $i->sort_order, 'stock' => (float) ($i->stock?->quantity ?? 0),
            'low_stock_threshold' => (float) ($i->stock?->low_stock_threshold ?? 0), 'image_path' => $i->image_path,
            'tr' => $this->translationsOf($i, ['name', 'description']),
        ];
        $this->image = null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(StockService $stock): void
    {
        $f = $this->validate([
            'form.name' => ['required', 'string', 'max:80', Rule::unique('ingredients', 'name')->ignore($this->editingId)],
            'form.ingredient_category_id' => 'nullable|exists:ingredient_categories,id',
            'form.new_category' => 'nullable|string|max:60',
            'form.description' => 'nullable|string|max:500',
            'form.unit' => 'required|in:g,piece',
            'form.grams_per_piece' => 'nullable|required_if:form.unit,piece|numeric|min:1|max:5000',
            'form.price' => 'required|numeric|min:0|max:10000',
            'form.calories' => 'required|numeric|min:0|max:1000',
            'form.protein' => 'required|numeric|min:0|max:100',
            'form.carbs' => 'required|numeric|min:0|max:100',
            'form.fat' => 'required|numeric|min:0|max:100',
            'form.min_amount' => 'required|numeric|min:0.01',
            'form.max_amount' => 'required|numeric|gte:form.min_amount',
            'form.default_amount' => 'required|numeric|gte:form.min_amount|lte:form.max_amount',
            'form.step' => 'required|numeric|min:0.01',
            'form.is_active' => 'boolean',
            'form.sort_order' => 'integer|min:0',
            'form.stock' => 'required|numeric|min:0',
            'form.low_stock_threshold' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:4096',
            ...$this->translationRules('form.tr', ['name', 'description']),
        ], [], ['form.name' => 'name', 'form.max_amount' => 'maximum', 'form.default_amount' => 'default amount', 'form.grams_per_piece' => 'grams per piece'])['form'];

        if ($f['unit'] === 'g' && $f['protein'] + $f['carbs'] + $f['fat'] > 100) {
            $this->addError('form.protein', __('Protein + carbs + fat cannot exceed 100 g per 100 g.'));

            return;
        }

        DB::transaction(function () use ($f, $stock) {
            $catId = $f['ingredient_category_id'];
            if (trim((string) $f['new_category']) !== '') {
                $catId = IngredientCategory::query()->firstOrCreate(['slug' => Str::slug($f['new_category'])], ['name' => trim($f['new_category']), 'sort_order' => 99])->id;
            }
            $path = $this->form['image_path'];
            if ($this->image) {
                $path = $this->image->store('ingredients', 'public');
                if ($this->form['image_path'] && ! str_starts_with($this->form['image_path'], 'http')) {
                    Storage::disk('public')->delete($this->form['image_path']);
                }
            }
            $ing = Ingredient::query()->updateOrCreate(['id' => $this->editingId], [
                'ingredient_category_id' => $catId, 'name' => $f['name'], 'slug' => Str::slug($f['name']), 'description' => $f['description'] ?: null,
                'image_path' => $path, 'unit' => $f['unit'], 'base_amount' => $f['unit'] === 'piece' ? 1 : 100,
                'grams_per_piece' => $f['unit'] === 'piece' ? $f['grams_per_piece'] : null, 'price_cents' => (int) round($f['price'] * 100),
                'calories' => $f['calories'], 'protein' => $f['protein'], 'carbs' => $f['carbs'], 'fat' => $f['fat'],
                'default_amount' => $f['default_amount'], 'min_amount' => $f['min_amount'], 'max_amount' => $f['max_amount'], 'step' => $f['step'],
                'is_active' => (bool) $f['is_active'], 'sort_order' => $f['sort_order'],
            ]);
            $this->applyTranslations($ing, $this->form['tr'] ?? []);
            $ing->save();
            $ing->stock()->updateOrCreate([], ['low_stock_threshold' => $f['low_stock_threshold']]);
            if ((float) $ing->fresh('stock')->stock->quantity !== (float) $f['stock']) {
                $stock->setQuantity($ing->fresh('stock'), (float) $f['stock'], auth()->user());
            }
        });
        $this->showForm = false;
        $this->dispatch('toast', message: __('Ingredient saved.'));
    }

    public function toggle(int $id): void
    {
        $i = Ingredient::query()->findOrFail($id);
        $i->update(['is_active' => ! $i->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.ingredients', [
            'ingredients' => Ingredient::query()->with(['stock', 'category'])
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->when($this->category, fn ($q) => $q->where('ingredient_category_id', $this->category))
                ->orderBy('ingredient_category_id')->orderBy('sort_order')->get(),
            'categories' => IngredientCategory::query()->orderBy('sort_order')->get(),
        ]);
    }
}
