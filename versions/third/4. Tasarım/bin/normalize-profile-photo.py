import io
import sys

from PIL import Image, ImageOps, UnidentifiedImageError


def normalize(source_file, output):
    try:
        with Image.open(source_file, formats=("JPEG", "PNG", "WEBP")) as source:
            if max(source.size) > 4096 or getattr(source, "is_animated", False):
                return 2
            source.draft("RGB", (768, 768))
            image = ImageOps.exif_transpose(source).convert("RGBA")
            image.thumbnail((768, 768), Image.Resampling.LANCZOS)
            jpeg = Image.new("RGB", image.size, "white")
            jpeg.paste(image, mask=image.getchannel("A"))
            jpeg.save(output, format="JPEG", quality=84, optimize=True)
    except (UnidentifiedImageError, Image.DecompressionBombError, OSError, ValueError, SyntaxError):
        return 3
    return 0


if __name__ == "__main__":
    if sys.argv[1] == "--socket":
        payload = sys.stdin.buffer.read(2 * 1024 * 1024 + 1)
        if len(payload) > 2 * 1024 * 1024:
            sys.stdout.buffer.write(bytes([2]))
        else:
            output = io.BytesIO()
            status = normalize(io.BytesIO(payload), output)
            sys.stdout.buffer.write(bytes([status]) + output.getvalue())
    else:
        sys.exit(normalize(sys.argv[1], sys.stdout.buffer))
