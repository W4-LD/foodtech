import crypto from 'node:crypto';

/** 256 bits of randomness, URL-safe. */
export function generateSessionToken(): string {
  return crypto.randomBytes(32).toString('base64url');
}

/** Tokens are stored hashed; the raw token only ever lives in the cookie. */
export function hashToken(token: string): string {
  return crypto.createHash('sha256').update(token).digest('hex');
}
