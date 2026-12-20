<?php

namespace App\Services\Nutrition;

use App\Exceptions\BusinessRuleException;

/**
 * Daily energy and macro targets from body stats (Mifflin-St Jeor + activity
 * factor). Deterministic server-side maths: the assistant never estimates.
 */
class NeedsCalculator
{
    /**
     * @param  array{weight_kg: float|int, height_cm: float|int, age?: ?int, sex?: ?string, trainings_per_week?: ?int, goal?: ?string, meals_per_day?: ?int}  $in
     */
    public function calculate(array $in): array
    {
        $w = (float) ($in['weight_kg'] ?? 0);
        $h = (float) ($in['height_cm'] ?? 0);
        if ($w < 30 || $w > 250 || $h < 120 || $h > 230) {
            throw new BusinessRuleException(__('Please give a weight between 30 and 250 kg and a height between 120 and 230 cm.'));
        }
        $age = max(14, min(90, (int) ($in['age'] ?? 30)));
        $sex = in_array($in['sex'] ?? 'male', ['female', 'f', 'woman'], true) ? 'female' : 'male';
        $trainings = max(0, min(14, (int) ($in['trainings_per_week'] ?? 0)));
        $goal = in_array($in['goal'] ?? 'maintain', ['lose', 'gain', 'maintain'], true) ? ($in['goal'] ?? 'maintain') : 'maintain';
        $meals = max(1, min(6, (int) ($in['meals_per_day'] ?? 3)));

        $bmr = 10 * $w + 6.25 * $h - 5 * $age + ($sex === 'male' ? 5 : -161);
        $factor = match (true) {
            $trainings === 0 => 1.2,
            $trainings <= 2 => 1.375,
            $trainings <= 4 => 1.55,
            $trainings <= 6 => 1.725,
            default => 1.9,
        };
        $tdee = $bmr * $factor;
        $target = match ($goal) {
            'lose' => $tdee * 0.8,       // ~20 % deficit
            'gain' => $tdee * 1.1,       // ~10 % surplus (lean gain)
            default => $tdee,
        };

        // Protein per kg: higher for training and for preserving muscle in a deficit.
        $proteinPerKg = match (true) {
            $goal === 'lose' => $trainings >= 3 ? 2.2 : 1.8,
            $trainings >= 3 => 2.0,
            $trainings >= 1 => 1.6,
            default => 1.2,
        };
        // In obesity, base protein on a reference weight so targets stay realistic.
        $bmi = $w / (($h / 100) ** 2);
        $refWeight = $bmi > 30 ? 25 * (($h / 100) ** 2) : $w;
        $protein = $proteinPerKg * $refWeight;
        $fat = $target * 0.25 / 9;
        $carbs = max(0, ($target - $protein * 4 - $fat * 9) / 4);

        $r = fn ($v) => (int) round($v);

        return [
            'inputs' => ['weight_kg' => $w, 'height_cm' => $h, 'age' => $age, 'sex' => $sex, 'trainings_per_week' => $trainings, 'goal' => $goal, 'meals_per_day' => $meals],
            'bmi' => round($bmi, 1),
            'bmr' => $r($bmr),
            'tdee' => $r($tdee),
            'activity_factor' => $factor,
            'daily' => ['calories' => $r($target), 'protein' => $r($protein), 'carbs' => $r($carbs), 'fat' => $r($fat)],
            'per_meal' => ['calories' => $r($target / $meals), 'protein' => $r($protein / $meals), 'carbs' => $r($carbs / $meals), 'fat' => $r($fat / $meals)],
            'method' => 'Mifflin-St Jeor',
        ];
    }
}
