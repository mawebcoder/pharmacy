#!/usr/bin/env python3
"""Cuts a product photo out of its plain light background, for placing it on a banner scene.

Usage: python3 -I cutout.py <photo> <out.png> [--threshold 28] [--feather 0.8] [--keep-background] [--close 9]

--close N closes speckled edges and fills holes: for white bottles on a white studio background (with --threshold 2-4).

--keep-background only trims the photo to the product (plus a small margin) and keeps its white background: use it
for products in white boxes on a light scene, placed with mix-blend-mode: multiply, where a cut-out would eat the
white box (white on white has no edge to find). Without it the script flood-fills the background from the photo's
edges (pixels close to the edge colour become transparent), trims to the product and softens the edge: good for
bottles, jars and tubes on white, and for dark scenes. Always look at the result.
"""

import argparse
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter

SENTINEL = (255, 0, 255, 0)


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("photo", type=Path)
    parser.add_argument("out", type=Path)
    parser.add_argument("--threshold", type=int, default=28)
    parser.add_argument("--feather", type=float, default=0.8)
    parser.add_argument("--keep-background", action="store_true")
    parser.add_argument("--close", type=int, default=0, help="close gaps of about this many px and fill holes (white packs)")
    args = parser.parse_args()

    image = Image.open(args.photo).convert("RGBA")
    width, height = image.size
    filled = image.copy()
    step = max(1, min(width, height) // 40)
    edge = [(x, 0) for x in range(0, width, step)] + [(x, height - 1) for x in range(0, width, step)]
    edge += [(0, y) for y in range(0, height, step)] + [(width - 1, y) for y in range(0, height, step)]
    for point in edge:
        if filled.getpixel(point) != SENTINEL:
            ImageDraw.floodfill(filled, point, SENTINEL, thresh=args.threshold)

    alpha = Image.new("L", image.size, 255)
    alpha.putdata([0 if pixel == SENTINEL else 255 for pixel in filled.getdata()])
    if args.close:
        # White packs on white: close the speckled edge, then fill every hole the outside can't reach.
        size = args.close | 1
        alpha = alpha.filter(ImageFilter.MaxFilter(size)).filter(ImageFilter.MinFilter(size))
        outside = alpha.copy()
        for point in edge:
            if outside.getpixel(point) == 0:
                ImageDraw.floodfill(outside, point, 128)
        alpha = outside.point(lambda value: 0 if value == 128 else 255)
    alpha = alpha.filter(ImageFilter.MinFilter(3)).filter(ImageFilter.GaussianBlur(args.feather))
    image.putalpha(alpha)

    box = alpha.point(lambda value: 255 if value > 8 else 0).getbbox()
    if box is None:
        raise SystemExit("Nothing left after removing the background: lower --threshold, or use the photo as it is.")
    if args.keep_background:
        margin = max(width, height) // 60
        box = (max(0, box[0] - margin), max(0, box[1] - margin), min(width, box[2] + margin), min(height, box[3] + margin))
        # A smooth lift so the studio background (about 245) becomes pure white and multiply leaves no grey rectangle.
        Image.open(args.photo).convert("RGB").crop(box).point(lambda value: min(255, round(value * 255 / 245))).save(args.out)
        print(f"{args.out}: {box[2] - box[0]}x{box[3] - box[1]}, trimmed, background kept (place with mix-blend-mode: multiply)")
        return
    image.crop(box).save(args.out)
    kept = sum(1 for value in alpha.getdata() if value > 8) * 100 // (width * height)
    print(f"{args.out}: {box[2] - box[0]}x{box[3] - box[1]}, product covers {kept}% of the photo")


if __name__ == "__main__":
    main()
