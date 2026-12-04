import { env } from '../config/env';
import { createPrismaClient } from './createPrismaClient';

/**
 * Single shared Prisma client for the API. All queries go through Prisma's
 * query builder, which parameterizes values — never build SQL by string
 * concatenation.
 */
export const prisma = createPrismaClient(env.DATABASE_URL);
