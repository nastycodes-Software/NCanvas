export interface User {
  id: string | number;
  username: string;
  email?: string;
  permissions: string[];
}

/**
 * Whether a user holds a permission. `*` grants everything, `prefix.*` every
 * permission under the prefix. The server decides again; this only decides
 * what the interface offers.
 */
export function hasPermission(user: User | null | undefined, permission: string): boolean {
  const permissions = user?.permissions ?? [];
  return permissions.includes('*') || permissions.includes(permission)
    || permissions.some((granted) => granted.endsWith('.*') && permission.startsWith(granted.slice(0, -1)));
}
