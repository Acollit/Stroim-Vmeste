import { readdir, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import sharp from 'sharp';

const IMAGE_EXTENSIONS = new Set( [ '.png', '.jpg', '.jpeg', '.gif' ] );
const TEXT_EXTENSIONS = new Set( [ '.html', '.css', '.js', '.json', '.php', '.xml', '.webmanifest' ] );

async function collectFiles( directory ) {
  let entries;
  try {
    entries = await readdir( directory, { withFileTypes: true } );
  } catch ( error ) {
    if ( 'ENOENT' === error.code ) return [];
    throw error;
  }
  const nested = await Promise.all( entries.map( ( entry ) => {
    const fullPath = path.join( directory, entry.name );
    return entry.isDirectory() ? collectFiles( fullPath ) : [ fullPath ];
  } ) );
  return nested.flat();
}

function resolveOutputPath( reference, currentFile, outputDirectory ) {
  if ( /^https?:\/\//i.test( reference ) ) return '';
  const pathname = reference.split( /[?#]/, 1 )[0];
  const absolutePath = pathname.startsWith( '/' ) ? path.resolve( outputDirectory, `.${ pathname }` ) : path.resolve( path.dirname( currentFile ), pathname );
  const relativePath = path.relative( outputDirectory, absolutePath );
  return relativePath.startsWith( '..' ) ? '' : relativePath.split( path.sep ).join( '/' );
}

export default function webpPlugin() {
  let outputDirectory;
  return {
    name: 'vite-output-webp',
    apply: 'build',
    configResolved( config ) { outputDirectory = path.resolve( config.build.outDir ); },
    async closeBundle() {
      const files = await collectFiles( outputDirectory );
      const images = files.filter( ( file ) => IMAGE_EXTENSIONS.has( path.extname( file ).toLowerCase() ) );
      const basenameCounts = new Map();
      const webpByPath = new Map();
      for ( const file of images ) {
        const parsed = path.parse( file );
        const key = path.join( parsed.dir.toLowerCase(), parsed.name.toLowerCase() );
        basenameCounts.set( key, ( basenameCounts.get( key ) || 0 ) + 1 );
      }
      for ( let index = 0; index < images.length; index += 4 ) {
        await Promise.all( images.slice( index, index + 4 ).map( async ( file ) => {
          const parsed = path.parse( file );
          const key = path.join( parsed.dir.toLowerCase(), parsed.name.toLowerCase() );
          const suffix = basenameCounts.get( key ) > 1 ? `-${ parsed.ext.slice( 1 ).toLowerCase() }` : '';
          const webpFile = path.join( parsed.dir, `${ parsed.name }${ suffix }.webp` );
          try {
            await sharp( file, { animated: file.toLowerCase().endsWith( '.gif' ) } ).webp( { quality: 82, effort: 5 } ).toFile( webpFile );
          } catch ( error ) {
            this.error( `WebP conversion failed for ${ path.relative( outputDirectory, file ) }: ${ error.message }` );
          }
          webpByPath.set( path.relative( outputDirectory, file ).split( path.sep ).join( '/' ), path.relative( outputDirectory, webpFile ).split( path.sep ).join( '/' ) );
        } ) );
      }
      const referencePattern = /(?:https?:\/\/[^"'()\s<>]+|(?:\/|\.\.?\/)?[^"'()\s&;<>]+?\.(?:png|jpe?g|gif))(?:[?#][^"'()\s<>]*)?/gi;
      let rewrittenReferences = 0;
      for ( const file of files.filter( ( item ) => TEXT_EXTENSIONS.has( path.extname( item ).toLowerCase() ) ) ) {
        const source = await readFile( file, 'utf8' );
        const rewritten = source.replace( referencePattern, ( reference ) => {
          const outputPath = resolveOutputPath( reference, file, outputDirectory );
          const webpPath = webpByPath.get( outputPath );
          if ( ! webpPath ) return reference;
          rewrittenReferences += 1;
          const originalPath = reference.split( /[?#]/, 1 )[0];
          const suffix = reference.slice( originalPath.length );
          const replacement = originalPath.startsWith( '/' ) ? `/${ webpPath }` : path.relative( path.dirname( file ), path.resolve( outputDirectory, webpPath ) ).split( path.sep ).join( '/' );
          return `${ replacement }${ suffix }`;
        } );
        if ( rewritten !== source ) await writeFile( file, rewritten );
      }
      console.log( `[webp] ${ images.length } images converted; ${ rewrittenReferences } references updated.` );
    },
  };
}
