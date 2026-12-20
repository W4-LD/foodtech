<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\EditsPlate;
use App\Models\Meal;
use App\Models\MealCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.staff')]
class MealEditor extends Component
{
    use \App\Livewire\Concerns\EditsTranslations;
    use EditsPlate, WithFileUploads;

    public ?int $mealId = null;

    /** French / Arabic name and description. */
    public array $tr = [];

    public string $name = '';

    public string $description = '';

    public ?int $categoryId = null;

    public string $newCategory = '';

    public float $prepFee = 15;

    public bool $isActive = true;

    public bool $isFeatured = false;

    public bool $inStandardPlan = false;

    public int $sortOrder = 0;

    public $image = null;

    public ?string $imagePath = null;

    public function mount($meal = null): void
    {
        $meal = $meal ? Meal::query()->with('ingredients')->findOrFail((int) $meal) : null;
        $this->tr = $this->translationsOf($meal, ['name', 'description']);
        if ($meal) {
            $this->mealId = $meal->id;
            $this->fill([
                'name' => $meal->name, 'description' => (string) $meal->description, 'categoryId' => $meal->meal_category_id,
                'prepFee' => $meal->price_adjustment_cents / 100, 'isActive' => $meal->is_active, 'isFeatured' => $meal->is_featured,
                'inStandardPlan' => $meal->in_standard_plan, 'sortOrder' => $meal->sort_order, 'imagePath' => $meal->image_path,
            ]);
            $this->loadRecipe($meal->recipe());
        } else {
            $this->categoryId = MealCategory::query()->orderBy('sort_order')->value('id');
            $this->sortOrder = (int) Meal::query()->max('sort_order') + 1;
        }
    }

    protected function plateAdjustmentCents(): int
    {
        return (int) round(((float) $this->prepFee) * 100);
    }

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('meals', 'name')->ignore($this->mealId)],
            'description' => 'nullable|string|max:1000',
            ...$this->translationRules('tr', ['name', 'description']),
            'categoryId' => 'nullable|exists:meal_categories,id',
            'newCategory' => 'nullable|string|max:60',
            'prepFee' => 'required|numeric|min:0|max:1000',
            'sortOrder' => 'integer|min:0',
            'image' => 'nullable|image|max:4096',
        ]);
        if ($this->plate['error']) {
            $this->addError('lines', $this->plate['error']);

            return null;
        }

        $meal = DB::transaction(function () {
            $categoryId = $this->categoryId;
            if (trim($this->newCategory) !== '') {
                $categoryId = MealCategory::query()->firstOrCreate(['slug' => Str::slug($this->newCategory)], ['name' => trim($this->newCategory), 'sort_order' => 99])->id;
            }
            $path = $this->imagePath;
            if ($this->image) {
                $path = $this->image->store('meals', 'public');
                if ($this->imagePath && ! str_starts_with($this->imagePath, 'http')) {
                    Storage::disk('public')->delete($this->imagePath);
                }
            }
            $meal = Meal::query()->updateOrCreate(['id' => $this->mealId], [
                'name' => $this->name, 'slug' => Str::slug($this->name), 'description' => $this->description ?: null,
                'meal_category_id' => $categoryId, 'price_adjustment_cents' => $this->plateAdjustmentCents(),
                'is_active' => $this->isActive, 'is_featured' => $this->isFeatured, 'in_standard_plan' => $this->inStandardPlan,
                'sort_order' => $this->sortOrder, 'image_path' => $path,
            ]);
            $this->applyTranslations($meal, $this->tr);
            $meal->save();
            $meal->ingredients()->sync(collect($this->recipe())->mapWithKeys(fn ($l) => [$l['ingredient_id'] => ['amount' => $l['amount']]])->all());

            return $meal;
        });
        session()->flash('success', __(':name saved.', ['name' => $meal->localized('name')]));

        return $this->redirectRoute('admin.meals');
    }

    public function delete()
    {
        $meal = Meal::query()->findOrFail($this->mealId);
        // Orders keep their own snapshot, so removing the meal never changes history.
        $meal->update(['is_active' => false]);
        $meal->delete();
        session()->flash('success', __('Meal deleted.'));

        return $this->redirectRoute('admin.meals');
    }

    public function render()
    {
        return view('livewire.admin.meal-editor', ['categories' => MealCategory::query()->orderBy('sort_order')->get()])
            ->title($this->mealId ? __('Edit meal') : __('New meal'));
    }
}
