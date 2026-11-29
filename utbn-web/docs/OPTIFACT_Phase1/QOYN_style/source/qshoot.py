"""Render the diagram HTML files to cropped PNGs with headless Edge."""
import subprocess, sys, os
from PIL import Image, ImageChops

EDGE = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
here = os.path.dirname(os.path.abspath(__file__))
prof = os.path.join(here, "edgeprof")
for name in sys.argv[1:]:
    src = os.path.join(here, name + ".html")
    raw = os.path.join(here, name + "_raw.png")
    out = os.path.join(here, "q_" + name + ".png")
    url = "file:///" + src.replace("\\", "/")
    subprocess.run([EDGE, "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--user-data-dir={prof}",
                    "--force-device-scale-factor=2.5", "--window-size=1000,1400", f"--screenshot={raw}", url],
                   stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=90)
    im = Image.open(raw).convert("RGB")
    bg = Image.new("RGB", im.size, (255, 255, 255))
    bbox = ImageChops.difference(im, bg).getbbox()
    pad = 12
    im = im.crop((max(0, bbox[0] - pad), max(0, bbox[1] - pad), min(im.width, bbox[2] + pad), min(im.height, bbox[3] + pad)))
    im.save(out, optimize=True)
    print(name, im.size)
