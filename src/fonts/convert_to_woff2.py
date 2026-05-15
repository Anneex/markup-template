"""
Convert DM Sans variable TTF fonts to WOFF2.

Requirements:
    pip install fonttools brotli

Usage:
    python convert_to_woff2.py
"""

from pathlib import Path
from fontTools.ttLib import TTFont

FONTS_DIR = Path(__file__).parent

TARGETS = [
    "Aeonik-Fono-Roman-VF.ttf",
]


def convert(ttf_path: Path) -> None:
    woff2_path = ttf_path.with_suffix(".woff2")
    font = TTFont(ttf_path)
    font.flavor = "woff2"
    font.save(woff2_path)

    before = ttf_path.stat().st_size / 1024
    after = woff2_path.stat().st_size / 1024
    saved = (1 - after / before) * 100
    print(f"{ttf_path.name}: {before:.1f} KB -> {after:.1f} KB (-{saved:.1f}%)")


def main() -> None:
    for name in TARGETS:
        path = FONTS_DIR / name
        if not path.exists():
            print(f"skip: {name} not found")
            continue
        convert(path)


if __name__ == "__main__":
    main()
