import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);

/** WordPress brings React along and prints it before the interface (`Admin::app()`); a second copy is not allowed in its directory. */
const GLOBALS: Record<string, string> = { react: 'React', 'react-dom': 'ReactDOM', 'react-dom/client': 'ReactDOM', 'react/jsx-runtime': 'ReactJSXRuntime' };
const wordpressReact = {
  name: 'wordpress-react',
  enforce: 'pre' as const,
  resolveId: (id: string) => (id in GLOBALS ? `\0${id}` : undefined),
  load: (id: string) => {
    const name = GLOBALS[id.slice(1)];
    if (!id.startsWith('\0') || !name) return undefined;
    const names = Object.keys(require(id.slice(1))).filter((key) => /^[a-z]\w*$/i.test(key));
    return `const library = window.${name};\nexport default library;\nexport const { ${names.join(', ')} } = library;`;
  },
};

export default defineConfig({
  // Relative, because nobody knows where WordPress keeps its plugins.
  base: './',
  plugins: [wordpressReact, react(), tailwindcss()],
  resolve: { alias: { '@': path.resolve(import.meta.dirname, 'src') } },
  build: {
    outDir: '../plugin/dist',
    emptyOutDir: true,
    manifest: true,
    modulePreload: { polyfill: false },
    rollupOptions: {
      input: 'src/main.tsx',
      // Fonts keep their names: plugin/resources/media.css uses them too.
      output: { assetFileNames: (file) => (file.names[0]?.endsWith('.woff2') ? 'fonts/[name][extname]' : 'assets/[name]-[hash][extname]') },
    },
  },
});
