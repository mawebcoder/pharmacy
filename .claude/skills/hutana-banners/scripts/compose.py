#!/usr/bin/env python3
"""Turns the picture Gemini rendered (products included) into one background per banner size.

Usage: python3 -I compose.py <spec.json> <out_dir>

The spec (coordinates in the picture's own pixels):
{
  "scene": "scene-desktop.jpg",          # Gemini's 21:9 picture
  "scene_mobile": "scene-mobile.jpg",    # optional: Gemini's 2:1 run, for tablet and mobile (else the 21:9 is used)
  "trim_right": 30,                      # optional: drop a darker strip Gemini sometimes leaves on an edge
  "soften": [[522, 476, 611, 518]],      # boxes of garbled small print on the packs, kept off the brand names
  "soften_radius": 1.6,
  "crops": {
    "desktop": {"box": [0, 60, 1463, 560], "extend": "right"},
    "tablet": [200, 0, 1280],
    "mobile": [200, 0, 1280]
  }
}

A crop is either [x, y, width] (the height follows the size's ratio) or {"box": [x, y, width, height], "extend":
"right" | "left"}: the box is scaled to the size's height and the calm side is extended to the full width with a
smooth gradient taken from that side (for a desktop band when the products are too tall for a 3.2:1 crop). The
soften boxes apply to the 21:9 picture; a scene_mobile is used as it is, with crops in its own pixels.

Writes <out_dir>/bg-desktop.png (1920x600), bg-tablet.png (1536x768) and bg-mobile.png (800x400); banner.html in
layout-scene uses them as backgrounds and adds the Persian text and the button.
"""

import argparse
import json
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter

SIZES = {"desktop": (1920, 600), "tablet": (1536, 768), "mobile": (800, 400)}
FADE = 420  # px of the scaled band that melt into the extension


def softened(scene: Image.Image, boxes: list[list[int]], radius: float) -> Image.Image:
    """Blurs garbled small print until it reads as texture, with a feathered edge so no box shows."""
    scene = scene.copy()
    for box in boxes:
        patch = scene.crop(box).filter(ImageFilter.GaussianBlur(radius))
        mask = Image.new("L", patch.size, 0)
        ImageDraw.Draw(mask).rectangle([1, 1, patch.width - 2, patch.height - 2], fill=255)
        scene.paste(patch, box[:2], mask.filter(ImageFilter.GaussianBlur(1.5)))
    return scene


def cropped(scene: Image.Image, crop: list[int], size: str) -> Image.Image:
    target_w, target_h = SIZES[size]
    x, y, width = crop
    height = round(width * target_h / target_w)
    if x + width > scene.width or y + height > scene.height:
        raise SystemExit(f"{size}: crop {crop} needs {width}x{height} from ({x}, {y}); the picture is "
                         f"{scene.width}x{scene.height}. Use a box with extend instead.")
    return scene.crop((x, y, x + width, y + height)).resize((target_w, target_h), Image.LANCZOS)


def extended(scene: Image.Image, box: list[int], side: str, size: str) -> Image.Image:
    """Scales the box to the size's height and extends its calm side with a smooth per-row gradient."""
    target_w, target_h = SIZES[size]
    x, y, width, height = box
    band = scene.crop((x, y, x + width, y + height))
    band = band.resize((round(band.width * target_h / band.height), target_h), Image.LANCZOS)
    if band.width >= target_w:
        return band.crop((0, 0, target_w, target_h))
    if side == "left":
        band = band.transpose(Image.FLIP_LEFT_RIGHT)
    calm = band.crop((band.width - 300, 0, band.width, target_h))
    canvas = calm.resize((1, target_h), Image.BOX).filter(ImageFilter.GaussianBlur(8)).resize((target_w, target_h))
    fade = min(FADE, band.width // 3)
    mask = Image.new("L", band.size, 255)
    mask.paste(Image.linear_gradient("L").rotate(-90).resize((fade, target_h)), (band.width - fade, 0))
    canvas.paste(band, (0, 0), mask)
    return canvas.transpose(Image.FLIP_LEFT_RIGHT) if side == "left" else canvas


def background(scene: Image.Image, crop: list[int] | dict, size: str) -> Image.Image:
    if isinstance(crop, dict):
        return extended(scene, crop["box"], crop.get("extend", "right"), size)
    return cropped(scene, crop, size)


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("spec", type=Path)
    parser.add_argument("out_dir", type=Path)
    args = parser.parse_args()
    spec = json.loads(args.spec.read_text())
    root = args.spec.parent
    scene = Image.open(root / spec["scene"]).convert("RGB")
    if spec.get("trim_right"):
        scene = scene.crop((0, 0, scene.width - spec["trim_right"], scene.height))
    scene = softened(scene, spec.get("soften", []), spec.get("soften_radius", 1.6))
    mobile_scene = Image.open(root / spec["scene_mobile"]).convert("RGB") if spec.get("scene_mobile") else scene
    args.out_dir.mkdir(parents=True, exist_ok=True)
    for size in SIZES:
        out = args.out_dir / f"bg-{size}.png"
        background(scene if size == "desktop" else mobile_scene, spec["crops"][size], size).save(out)
        print(f"{size}: {out}")


if __name__ == "__main__":
    main()
