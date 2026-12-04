// Re-export the shared contract so the client imports types from one place.
export type {
  AdminDashboardPayload,
  ApiFailure,
  ApiFieldError,
  ApiResponse,
  ApiSuccess,
  AuthUserPayload,
  CustomerDashboardPayload,
  KitchenDashboardPayload,
  LoginInput,
  PublicUser,
  RegisterInput,
  Role,
} from '@foodtech/shared';

export type AuthStatus = 'loading' | 'authenticated' | 'unauthenticated';

export type FieldErrors = Partial<Record<string, string>>;
