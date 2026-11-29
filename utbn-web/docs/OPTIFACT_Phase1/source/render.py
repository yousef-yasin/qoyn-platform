import fitz, sys
d = fitz.open(sys.argv[1]); pre = sys.argv[2]
print("pages:", d.page_count)
for i, p in enumerate(d):
    p.get_pixmap(dpi=int(sys.argv[3]) if len(sys.argv) > 3 else 80).save(f"{pre}-{i+1}.png")
