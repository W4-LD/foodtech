import { slugify, type MealDTO, type mealInputSchema } from '@foodtech/shared';
import type { z } from 'zod';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { MEAL_INCLUDE, toMealDTO } from '../utils/serializers';
import { catalogService } from './catalog.service';

type MealData = z.output<typeof mealInputSchema>;

async function uniqueMealSlug(name: string, excludeId?: string) {
  const root = slugify(name) || 'meal';
  let slug = root;
  for (let n = 2; ; n++) {
    const hit = await prisma.meal.findUnique({ where: { slug }, select: { id: true } });
    if (!hit || hit.id === excludeId) return slug;
    slug = `${root}-${n}`;
  }
}

/** Admin-built meals must follow the same rules customers do. */
async function assertValidRecipe(ingredients: MealData['ingredients']) {
  const { problems, rows } = await catalogService.evaluateSelection(ingredients, { requireOrderable: false });
  const missing = ingredients.filter((i) => !rows.has(i.ingredientId));
  if (missing.length) throw AppError.badRequest('Unknown ingredient in recipe');
  if (problems.length) {
    throw AppError.badRequest(
      'This recipe breaks the builder rules',
      problems.map((message) => ({ field: 'ingredients', message })),
    );
  }
}

export const mealService = {
  async list(opts: { includeInactive?: boolean } = {}): Promise<MealDTO[]> {
    const meals = await prisma.meal.findMany({
      where: opts.includeInactive ? {} : { isActive: true },
      orderBy: [{ isFeatured: 'desc' }, { sortOrder: 'asc' }, { name: 'asc' }],
      include: MEAL_INCLUDE,
    });
    return meals.map(toMealDTO);
  },

  async get(id: string, opts: { includeInactive?: boolean } = {}): Promise<MealDTO> {
    const meal = await prisma.meal.findUnique({ where: { id }, include: MEAL_INCLUDE });
    if (!meal || (!meal.isActive && !opts.includeInactive)) throw AppError.notFound('Meal not found');
    return toMealDTO(meal);
  },

  async create(data: MealData): Promise<MealDTO> {
    await assertValidRecipe(data.ingredients);
    const { ingredients, ...fields } = data;
    const meal = await prisma.meal.create({
      data: {
        ...fields,
        slug: await uniqueMealSlug(data.name),
        ingredients: { create: ingredients.map((i) => ({ ingredientId: i.ingredientId, quantity: i.quantity })) },
      },
      include: MEAL_INCLUDE,
    });
    return toMealDTO(meal);
  },

  async update(id: string, data: MealData): Promise<MealDTO> {
    await assertValidRecipe(data.ingredients);
    const { ingredients, ...fields } = data;
    const meal = await prisma.$transaction(async (tx) => {
      await tx.meal.update({ where: { id }, data: { ...fields, slug: await uniqueMealSlug(data.name, id) } });
      await tx.mealIngredient.deleteMany({ where: { mealId: id } });
      await tx.mealIngredient.createMany({
        data: ingredients.map((i) => ({ mealId: id, ingredientId: i.ingredientId, quantity: i.quantity })),
      });
      return tx.meal.findUniqueOrThrow({ where: { id }, include: MEAL_INCLUDE });
    });
    return toMealDTO(meal);
  },

  async remove(id: string) {
    const meal = await prisma.meal.delete({ where: { id } });
    return { id: meal.id, name: meal.name };
  },
};
