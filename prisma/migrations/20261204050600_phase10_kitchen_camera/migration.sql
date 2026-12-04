-- CreateEnum
CREATE TYPE "KitchenSessionStatus" AS ENUM ('LIVE', 'ENDED');

-- CreateTable
CREATE TABLE "kitchen_sessions" (
    "id" UUID NOT NULL,
    "started_by_id" UUID,
    "title" VARCHAR(100) NOT NULL DEFAULT 'Kitchen live',
    "status" "KitchenSessionStatus" NOT NULL DEFAULT 'LIVE',
    "started_at" TIMESTAMPTZ(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "ended_at" TIMESTAMPTZ(3),

    CONSTRAINT "kitchen_sessions_pkey" PRIMARY KEY ("id")
);

-- CreateTable
CREATE TABLE "camera_access_tokens" (
    "id" UUID NOT NULL,
    "token_hash" VARCHAR(64) NOT NULL,
    "user_id" UUID NOT NULL,
    "order_id" UUID,
    "kitchen_session_id" UUID NOT NULL,
    "expires_at" TIMESTAMPTZ(3) NOT NULL,
    "revoked_at" TIMESTAMPTZ(3),
    "last_used_at" TIMESTAMPTZ(3),
    "created_at" TIMESTAMPTZ(3) NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT "camera_access_tokens_pkey" PRIMARY KEY ("id")
);

-- CreateIndex
CREATE INDEX "kitchen_sessions_status_idx" ON "kitchen_sessions"("status");

-- CreateIndex
CREATE UNIQUE INDEX "camera_access_tokens_token_hash_key" ON "camera_access_tokens"("token_hash");

-- CreateIndex
CREATE INDEX "camera_access_tokens_user_id_idx" ON "camera_access_tokens"("user_id");

-- CreateIndex
CREATE INDEX "camera_access_tokens_kitchen_session_id_idx" ON "camera_access_tokens"("kitchen_session_id");

-- CreateIndex
CREATE INDEX "camera_access_tokens_expires_at_idx" ON "camera_access_tokens"("expires_at");

-- AddForeignKey
ALTER TABLE "kitchen_sessions" ADD CONSTRAINT "kitchen_sessions_started_by_id_fkey" FOREIGN KEY ("started_by_id") REFERENCES "users"("id") ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "camera_access_tokens" ADD CONSTRAINT "camera_access_tokens_user_id_fkey" FOREIGN KEY ("user_id") REFERENCES "users"("id") ON DELETE CASCADE ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "camera_access_tokens" ADD CONSTRAINT "camera_access_tokens_order_id_fkey" FOREIGN KEY ("order_id") REFERENCES "orders"("id") ON DELETE SET NULL ON UPDATE CASCADE;

-- AddForeignKey
ALTER TABLE "camera_access_tokens" ADD CONSTRAINT "camera_access_tokens_kitchen_session_id_fkey" FOREIGN KEY ("kitchen_session_id") REFERENCES "kitchen_sessions"("id") ON DELETE CASCADE ON UPDATE CASCADE;
