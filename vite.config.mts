import vuePlugin from '@vitejs/plugin-vue';
import path from 'path';
import { fileURLToPath } from 'url';
import { defineConfig } from 'vite';
import symfonyPlugin from 'vite-plugin-symfony';
import { execSync } from 'child_process';
import tenants from './tenants/tenants.json' with { type: 'json' };

const tenantEntries = Object.fromEntries(
  tenants.map((tenantId) => [
    `tenant-${tenantId}-public`,
    `./tenants/${tenantId}/assets/styles/public.css`,
  ]),
);

const __dirname = path.dirname(fileURLToPath(import.meta.url));

export default defineConfig({
  plugins: [
    vuePlugin(),
    symfonyPlugin({
      stimulus: './assets/js/shared/vue-controllers.json',
    }),
  ],

  define: {
    __GIT_HASH__: JSON.stringify(
      process.env.REVISION ||
        execSync('git rev-parse HEAD').toString().trim(),
    ),
  },

  build: {
    manifest: true,
    rollupOptions: {
      input: {
        admin: './assets/js/admin/index.ts',
        public: './assets/js/public/index.ts',
        ...tenantEntries,
      },
      output: {
        assetFileNames: () => {
          return 'assets/[name]-[hash][extname]';
        },
      },
    },
    assetsInlineLimit: 0,
  },

  html: {
    cspNonce: 'vite-nonce',
  },

  server: {
    cors: {
      origin: [
        'http://localhost:8000',
        'http://localhost:8001',
        'http://localhost:8100',
        'http://localhost:8101',
        /^https?:\/\/[\w-]+\.local$/,
      ],
    },
    host: 'localhost',
    port: 8010,
  },

  resolve: {
    alias: {
      /**
       * The import aliases below are defined in multiple files. So remember to update them all if you change one.
       * - tsconfig.json
       * - vitest.config.mts
       * - vite.config.mts
       */

      '@js': path.resolve(__dirname, 'assets/js/'),
      '@fonts': path.resolve(__dirname, 'assets/fonts/'),
      '@img': path.resolve(__dirname, 'public/img/'),
      '@styles': path.resolve(__dirname, 'assets/styles/'),
      '@test': path.resolve(__dirname, 'assets/js/test/'),
      '@utils': path.resolve(__dirname, 'assets/js/utils/'),
      '@admin-fe': path.resolve(__dirname, 'assets/js/admin/vue/'),
    },
  },
});
