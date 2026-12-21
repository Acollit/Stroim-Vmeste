export function getImageUrl(file, imageBase = '') {
  const filename = file.replace(/^\/+/, '');
  const base = imageBase.replace(/\/+$/, '');

  return base ? `${base}/${filename}` : `/img/${filename}`;
}
