#!/usr/bin/env python3
"""Renders one banner HTML file at the three hutana.ir banner sizes with headless Chrome.

Usage: python3 -I render.py <banner.html> <out_dir> [--only desktop|tablet|mobile] [--quality 82]

Writes <out_dir>/{desktop,tablet,mobile}.png (for review) and .webp (to upload), and prints each file's size.
The page picks its layout from the viewport (CSS media queries); see ../assets/template.html.
"""

import argparse
import shutil
import subprocess
import sys
from pathlib import Path

from PIL import Image

# The banner_* presets in config/media-presets.php (minimum sizes and ratios checked on upload).
SIZES = {"desktop": (1920, 600), "tablet": (1536, 768), "mobile": (800, 400)}
MAX_KB = {"desktop": 400, "tablet": 350, "mobile": 150}


def chrome() -> str:
    for name in ("google-chrome", "google-chrome-stable", "chromium", "chromium-browser"):
        path = shutil.which(name)
        if path:
            return path
    sys.exit("No Chrome or Chromium found on PATH.")


def render(html: Path, out_dir: Path, name: str, quality: int) -> None:
    width, height = SIZES[name]
    png = out_dir / f"{name}.png"
    subprocess.run(
        [
            chrome(), "--headless=new", "--disable-gpu", "--hide-scrollbars", "--no-first-run",
            "--force-device-scale-factor=1", "--allow-file-access-from-files",
            "--virtual-time-budget=6000", f"--window-size={width},{height}",
            f"--screenshot={png}", html.resolve().as_uri(),
        ],
        check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    )
    image = Image.open(png).convert("RGB")
    if image.size != (width, height):
        image = image.crop((0, 0, width, height))
        image.save(png)
    webp = out_dir / f"{name}.webp"
    image.save(webp, "WEBP", quality=quality, method=6)
    kb = webp.stat().st_size // 1024
    warning = f"  (over {MAX_KB[name]} KB: lower --quality or simplify the scene)" if kb > MAX_KB[name] else ""
    print(f"{name}: {width}x{height}  {webp}  {kb} KB{warning}")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("html", type=Path)
    parser.add_argument("out_dir", type=Path)
    parser.add_argument("--only", choices=SIZES.keys())
    parser.add_argument("--quality", type=int, default=82)
    args = parser.parse_args()
    args.out_dir.mkdir(parents=True, exist_ok=True)
    for name in [args.only] if args.only else SIZES:
        render(args.html, args.out_dir, name, args.quality)


if __name__ == "__main__":
    main()
