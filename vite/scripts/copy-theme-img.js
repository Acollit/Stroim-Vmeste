import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

// PHP-шаблоны темы не проходят через Vite и не могут ссылаться на хэшированные
// имена файлов из dist/assets — поэтому иконки/логотипы дублируются как есть
// в dist/img, и в PHP используется get_theme_file_uri('dist/img/...').
const dirname = path.dirname(fileURLToPath(import.meta.url));
const src = path.resolve(dirname, '../../src/img');
const dest = path.resolve(dirname, '../../docker/theme/dist/img');

fs.cpSync(src, dest, { recursive: true });

async function collectRasterImages( directory ) {
  const entries = await fs.promises.readdir( directory, { withFileTypes: true } );
  const nested = await Promise.all( entries.map( async ( entry ) => {
    const fullPath = path.join( directory, entry.name );
    return entry.isDirectory() ? collectRasterImages( fullPath ) : /\.(?:png|jpe?g|gif)$/i.test( entry.name ) ? [ fullPath ] : [];
  } ) );
  return nested.flat();
}

const images = await collectRasterImages( dest );
await Promise.all( images.map( async ( file ) => {
  const webpFile = file.replace( /\.(?:png|jpe?g|gif)$/i, '.webp' );
  await sharp( file, { animated: file.toLowerCase().endsWith( '.gif' ) } ).webp( { quality: 82, effort: 5 } ).toFile( webpFile );
} ) );
console.log( `[copy-theme-img] ${ images.length } raster images copied and converted to WebP.` );
