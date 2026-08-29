
/**
 * What a file is called in the library: its title when it has one, otherwise
 * the name it was uploaded under. The storage name (`asset_<hash>-…`) is an
 * implementation detail and stays out of the primary UI.
 */
export function assetLabel(asset: { filename: string; original_filename?: string | null; title?: string | null }): string {
  return asset.title?.trim() || asset.original_filename || asset.filename;
}


export function slugify(value: string): string {
  return value.toLowerCase().replace(/[äöüß]/g, (c) => ({ ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' })[c] ?? c).normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
}
