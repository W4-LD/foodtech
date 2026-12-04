-- CreateTable
CREATE TABLE "saved_meals" (
    "id" UUID NOT NULL,
    "user_id" UUID NOT NULL,
    "name" VARCHAR(100) NOT NULL,
    "created_at" TIMESTAMPTZ(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" TIMESTAMPTZ(3) NOT NULL,

    CONSTRAINT "saved_meals_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "saved_meal_ingredients" (
    "saved_meal_id" UUID NOT NULL,
    "ingredient_id" UUID NOT NULL,
    "quantity" INTEGER NOT NULL,

    CONSTRAINT "saved_meal_ingredients_pkey" PRIMARY KEY ("saved_meal_id","ingredient_id")
);

-- CreateIndex
CREATE INDEX "saved_meals_user_id_idx" ON "saved_meals"("user_id");

-- CreateIndex
CREATE INDEX "saved_meal_ingredients_ingredient_id_idx" ON "saved_meal_ingredients"("ingredient_id");

-- AddForeignKey
ALTER TABLE "saved_meals" ADD CONSTRAINT "saved_meals_user_id_fkey" FOREIGN KEY ("user_id") REFERENCES "users"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "saved_meal_ingredients" ADD CONSTRAINT "saved_meal_ingredients_saved_meal_id_fkey" FOREIGN KEY ("saved_meal_id") REFERENCES "saved_meals"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "saved_meal_ingredients" ADD CONSTRAINT "saved_meal_ingredients_ingredient_id_fkey" FOREIGN KEY ("ingredient_id") REFERENCES "ingredients"("id") ON DELETE CASCADE ON UPDATE CASCADE;
