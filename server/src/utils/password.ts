import argon2 from 'argon2';

/**
 * Argon2id with OWASP-recommended parameters (19 MiB memory, 2 iterations).
 * The hash string embeds its own salt and parameters, so they can be raised
 * later without breaking existing hashes.
 */
const HASH_OPTIONS = {
  type: argon2.argon2id,
  memoryCost: 19456,
  timeCost: 2,
  parallelism: 1,
} as const;

export function hashPassword(plain: string): Promise<string> {
  return argon2.hash(plain, HASH_OPTIONS);
}

export async function verifyPassword(hash: string, plain: string): Promise<boolean> {
  try {
    return await argon2.verify(hash, plain);
  } catch {
    return false;
  }
}

/**
 * A real Argon2id hash of a random value, used to spend the same time
 * verifying a login for an unknown email as for a known one. This prevents
 * discovering which emails are registered by timing the login endpoint.
 */
let dummyHash: Promise<string> | null = null;
export function getDummyHash(): Promise<string> {
  dummyHash ??= hashPassword(`dummy-${Math.random()}-${Date.now()}`);
  return dummyHash;
}
