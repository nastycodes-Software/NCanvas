/**
 * Flowbite's vanilla runtime for the Builder canvas.
 *
 * The same vendored MIT build the published page gets (resources/flowbite,
 * v4.0.2), so an interactive component behaves identically in the Builder
 * preview and on the live site — dropdowns open, modals show, accordions
 * expand.
 *
 * The canvas re-renders its HTML on every document change, so Flowbite is
 * re-initialised after each render rather than only on load.
 */
import flowbiteSource from '../../../../../plugin/resources/flowbite/flowbite.min.js?raw';

export const FLOWBITE_RUNTIME_JS: string = String(flowbiteSource);

/**
 * Script appended to the canvas document: loads Flowbite, then re-initialises
 * it whenever the runtime reports that it replaced the document body.
 */
export const FLOWBITE_CANVAS_BOOTSTRAP = `
(function () {
  function reinit() {
    try {
      if (typeof window.initFlowbite === 'function') window.initFlowbite();
    } catch (error) {
      // A component that cannot initialise must never take the canvas down.
      if (window.console) console.warn('Flowbite init skipped:', error);
    }
  }
  window.__ncFlowbiteInit = reinit;
  document.addEventListener('DOMContentLoaded', reinit);
  reinit();
})();
`;
