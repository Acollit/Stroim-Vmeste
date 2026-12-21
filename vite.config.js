import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import autoprefixer from 'autoprefixer';
import htmlInclude from './vite/plugins/html-include.js';
import webpPlugin from './vite/plugins/webp.js';

const dirname = path.dirname(fileURLToPath(import.meta.url));

// vite            — сборка вёрстки в dist/
// vite --mode wp  — сборка ассетов в тему WP (docker/theme/dist)
export default defineConfig(({ mode }) => {
  const isWp = mode === 'wp';

  return {
    root: path.resolve(dirname, 'src'),
    publicDir: path.resolve(dirname, 'public'),
    plugins: [htmlInclude(), webpPlugin()],

    css: {
      postcss: {
        plugins: [autoprefixer()],
      },
    },

    server: {
      port: 5173,
      proxy: {
        '/wp-json': {
          target: 'http://localhost:8080',
          changeOrigin: true,
          secure: false,
        },
        '/wp-admin': {
          target: 'http://localhost:8080',
          changeOrigin: true,
          secure: false,
        },
      },
    },

    build: {
      outDir: isWp ? path.resolve(dirname, 'docker/theme/dist') : path.resolve(dirname, 'dist'),
      emptyOutDir: true,
      manifest: isWp,
      rollupOptions: {
        input: {
          index: path.resolve(dirname, 'src/index.html'),
          catalog: path.resolve(dirname, 'src/catalog.html'),
          sale: path.resolve(dirname, 'src/sale.html'),
          product: path.resolve(dirname, 'src/product.html'),
          cart: path.resolve(dirname, 'src/cart.html'),
          checkout: path.resolve(dirname, 'src/checkout.html'),
          'thank-you': path.resolve(dirname, 'src/thank-you.html'),
          login: path.resolve(dirname, 'src/login.html'),
          register: path.resolve(dirname, 'src/register.html'),
          'password-recovery': path.resolve(dirname, 'src/password-recovery.html'),
          'account-orders': path.resolve(dirname, 'src/account-orders.html'),
          'account-order-detail': path.resolve(dirname, 'src/account-order-detail.html'),
          'account-profile': path.resolve(dirname, 'src/account-profile.html'),
          'account-favorites': path.resolve(dirname, 'src/account-favorites.html'),
          'account-addresses': path.resolve(dirname, 'src/account-addresses.html'),
          'account-payment': path.resolve(dirname, 'src/account-payment.html'),
          'account-notifications': path.resolve(dirname, 'src/account-notifications.html'),
          'account-b2b-objects': path.resolve(dirname, 'src/account-b2b-objects.html'),
          blog: path.resolve(dirname, 'src/blog.html'),
          article: path.resolve(dirname, 'src/article.html'),
          about: path.resolve(dirname, 'src/about.html'),
          contacts: path.resolve(dirname, 'src/contacts.html'),
          reviews: path.resolve(dirname, 'src/reviews.html'),
          delivery: path.resolve(dirname, 'src/delivery.html'),
          documents: path.resolve(dirname, 'src/documents.html'),
          privacy: path.resolve(dirname, 'src/privacy.html'),
          agreement: path.resolve(dirname, 'src/agreement.html'),
          offer: path.resolve(dirname, 'src/offer.html'),
          b2b: path.resolve(dirname, 'src/b2b.html'),
          404: path.resolve(dirname, 'src/404.html'),
        },
      },
    },
  };
});
