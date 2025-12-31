Generating demo WebP images

This repo includes small base64 placeholder files in `images/*.webp.b64` and a helper script `api/write_images_from_b64.php` that will decode them into binary `.webp` files on the host.

To write the demo images on your server (requires PHP CLI):

```bash
php api/write_images_from_b64.php
```

This will create `images/*.webp` files from the bundled `.b64` placeholders. Replace them with your optimized `.webp` exports when ready.

If you prefer to convert originals locally, here are recommended commands (ImageMagick / cwebp):

ImageMagick (resize + convert):

```bash
magick input.jpg -strip -resize 1600x -quality 85 output.webp
magick input.jpg -strip -resize 400x -quality 70 output-thumb.webp
```

libwebp (cwebp):

```bash
cwebp -q 85 input.jpg -o output.webp
cwebp -q 70 -resize 400 0 input.jpg -o output-thumb.webp
```

Replace the generated `images/*.webp` files in the repo when you have high-quality exports.

Note about the homepage hero image:

 - The homepage `hero` uses `images/hero.webp`. A low-res placeholder `images/hero.webp.b64` is bundled here. For best results, replace `images/hero.webp` with a cropped, optimized WebP export of your attached banner (suggested width 2000px, quality 80).

