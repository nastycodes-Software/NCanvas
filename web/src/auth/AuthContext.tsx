import type { User } from '@/lib/auth';
import { host } from '@/lib/host';

const user: User = { id: host.user.id, username: host.user.name, email: host.user.email, permissions: host.permissions };

/** The person signed in to WordPress. */
export function useAuth(): { user: User } {
  return { user };
}
