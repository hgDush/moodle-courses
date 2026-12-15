#!/usr/bin/env python3
"""Prepare images for the H5P elements (all from the package or the team's own screenshots).

  slides/s-01..24.png   slides of M3_..._Slides.pptx rendered at 1600x900 (LibreOffice -> PDF -> pdftoppm)
  portal-estonia.png    own screenshot of https://www.eesti.ee/en, cropped, with date caption
  portal-kosovo.png     own screenshot of https://ekosova.rks-gov.net/, cropped, with date caption
  figure-1-1.png        Figure 1.1 of the C6 eTextbook chapter (word/media/image1.png)
  dnd-levels.png        background for "Three levels of change" (own drawing, colours of slide 6)
  dnd-actors.png        background for the actor map (own drawing, colours of slide 10)
Usage: make_assets.py <portals_dir> <figure.png> <out_dir>
"""
import os
import shutil
import sys
from PIL import Image, ImageDraw, ImageFont

portals, figure, out = sys.argv[1], sys.argv[2], sys.argv[3]
FONT = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"
BOLD = "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"


def caption(src, dst, label, date, url, crop_h=560):
    im = Image.open(src).convert("RGB")
    im = im.crop((0, 0, im.width, crop_h))
    bar = 44
    canvas = Image.new("RGB", (im.width, crop_h + bar), "#222222")
    canvas.paste(im, (0, bar))          # caption on top: H5P puts its own labels at the bottom
    d = ImageDraw.Draw(canvas)
    d.text((16, 10), f"{label} - {url} - own screenshot, {date}", fill="white", font=ImageFont.truetype(FONT, 20))
    canvas.save(dst)


caption(f"{portals}/estonia-eesti-ee-2026-12-15.png", f"{out}/portal-estonia.png",
        "Estonia: State portal eesti.ee", "15.12.2026", "www.eesti.ee/en")
caption(f"{portals}/kosovo-ekosova-2026-12-15.png", f"{out}/portal-kosovo.png",
        "Kosovo: eKosova", "15.12.2026", "ekosova.rks-gov.net")
if os.path.abspath(figure) != os.path.abspath(f"{out}/figure-1-1.png"):
    shutil.copy(figure, f"{out}/figure-1-1.png")


def columns(dst, w, h, band, cols):
    im = Image.new("RGB", (w, h), "#f7f5f2")
    d = ImageDraw.Draw(im)
    d.rectangle((0, 0, w, band), fill="#ece8e3")
    n = len(cols)
    gap = 6
    cw = (w - gap * (n + 1)) // n
    for i, colour in enumerate(cols):
        x0 = gap + i * (cw + gap)
        d.rounded_rectangle((x0, band + gap, x0 + cw, h - gap), radius=14, fill=colour)
    im.save(dst)


# light tints of the slide colours (purple / teal / orange)
columns(f"{out}/dnd-levels.png", 600, 650, 276, ["#e9dfe8", "#dcefef", "#f8e4dc"])
columns(f"{out}/dnd-actors.png", 600, 512, 168, ["#dcefef", "#e9dfe8"])
print("assets ready in", out)
