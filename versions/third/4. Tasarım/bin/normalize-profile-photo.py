import sys

from PIL import Image, ImageOps, UnidentifiedImageError


def main():
    try:
        with Image.open(sys.argv[1], formats=("JPEG", "PNG", "WEBP")) as source:
            if max(source.size) > 4096 or getattr(source, "is_animated", False):
                return 2
            source.draft("RGB", (768, 768))
            image = ImageOps.exif_transpose(source).convert("RGBA")
            image.thumbnail((768, 768), Image.Resampling.LANCZOS)
            jpeg = Image.new("RGB", image.size, "white")
            jpeg.paste(image, mask=image.getchannel("A"))
            jpeg.save(sys.stdout.buffer, format="JPEG", quality=84, optimize=True)
    except (UnidentifiedImageError, Image.DecompressionBombError, OSError, ValueError, SyntaxError):
        return 3
    return 0


if __name__ == "__main__":
    sys.exit(main())
