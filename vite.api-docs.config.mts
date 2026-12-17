import path from 'path';
import { fileURLToPath } from 'url';
import { defineConfig } from 'vite';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
  root: path.resolve(__dirname, 'assets/api-docs'),
  base: '/api/',
  publicDir: false,

  build: {
    outDir: path.resolve(__dirname, 'public/api'),
    // public/api also holds the specs that `composer run openapi:export` writes.
    emptyOutDir: false,
    assetsInlineLimit: 0,
  },
});
