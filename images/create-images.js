const sharp = require('sharp');

const images = [
  {name: 'engine', color: '#4a90e2'},
  {name: 'brake', color: '#e2594a'},
  {name: 'battery', color: '#4ae290'},
  {name: 'service', color: '#9e4ae2'}
];

Promise.all(images.map(img => {
  return Promise.all([
    sharp({create: {width: 800, height: 600, channels: 3, background: img.color}})
      .webp({quality: 85}).toFile(`${img.name}.webp`),
    sharp({create: {width: 240, height: 180, channels: 3, background: img.color}})
      .webp({quality: 85}).toFile(`${img.name}_thumb.webp`)
  ]);
})).then(() => console.log('✓ All placeholder images created')).catch(e => console.error(e));
