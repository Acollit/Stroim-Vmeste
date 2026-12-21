import fs from 'node:fs';
import path from 'node:path';

const INCLUDE_RE = /<include\s+src="([^"]+)"[^>]*>\s*<\/include>/g;

/**
 * Аналог gulp-file-include для Vite.
 * Поддерживает синтаксис <include src="partials/head.html"></include>
 * - путь относительно текущего файла (в т.ч. из самих партиалов)
 * - путь от корня сборки: <include src="/partials/head.html"></include>
 */
export default function htmlInclude() {
  let root = process.cwd();

  return {
    name: 'html-include',

    configResolved(config) {
      root = config.root;
    },

    transformIndexHtml: {
      order: 'pre',
      handler(html, ctx) {
        return processIncludes(html, path.dirname(ctx.filename), root, new Set());
      },
    },

    // полная перезагрузка страницы при правке партиалов в dev-режиме
    configureServer(server) {
      const reload = (file) => {
        if (file.endsWith('.html')) {
          server.ws.send({ type: 'full-reload' });
        }
      };
      server.watcher.on('change', reload);
      server.watcher.on('add', reload);
      server.watcher.on('unlink', reload);
    },
  };
}

function processIncludes(html, baseDir, root, stack) {
  return html.replace(INCLUDE_RE, (_, src) => {
    const clean = src.replace(/^[/\\]+/, '');
    const abs = path.isAbsolute(src)
      ? path.resolve(root, clean)
      : path.resolve(baseDir, clean);

    if (!fs.existsSync(abs)) {
      console.warn(`[html-include] файл не найден: ${src} (${abs})`);
      return `<!-- include not found: ${src} -->`;
    }

    if (stack.has(abs)) {
      console.warn(`[html-include] циклическое включение: ${src}`);
      return '';
    }

    stack.add(abs);
    let content = fs.readFileSync(abs, 'utf-8');
    content = processIncludes(content, path.dirname(abs), root, stack);
    stack.delete(abs);

    return content;
  });
}
