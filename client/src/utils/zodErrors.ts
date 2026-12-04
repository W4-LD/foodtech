import type { ZodError } from 'zod';
import type { ApiFieldError, FieldErrors } from '../types';

/** First message per field, from a client-side Zod error. */
export function zodToFieldErrors(error: ZodError): FieldErrors {
  const out: FieldErrors = {};
  for (const issue of error.issues) {
    const key = String(issue.path[0] ?? '_');
    out[key] ??= issue.message;
  }
  return out;
}

/** First message per field, from the API's `errors` array. */
export function apiToFieldErrors(errors: ApiFieldError[] | undefined): FieldErrors {
  const out: FieldErrors = {};
  for (const e of errors ?? []) out[e.field] ??= e.message;
  return out;
}
