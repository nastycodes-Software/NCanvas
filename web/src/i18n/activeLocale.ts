/**
 * The locale the interface is currently shown in, readable from plain code.
 *
 * `lib/api.ts` sends it with every request so server-side messages come back
 * in the language of the screen; it lives outside React because the API
 * client is not a component.
 */
export { shownLocale as getActiveLocale } from './translations';
