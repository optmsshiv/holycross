#!/usr/bin/env python3
"""
Stage 2 build — produces the self-contained homepage preview:
  /home/user/holy-cross-homepage.html
Inlines fonts (data URIs), all CSS, both JS files and all SVG images,
so the file previews and travels exactly like the Stage 1 system sheet.
Production files remain in /home/user/website/.
"""
import base64, pathlib, re

WEB = pathlib.Path("/home/user/website")
OUT = pathlib.Path("/home/user/holy-cross-homepage.html")

def read(p): return (WEB / p).read_text(encoding="utf-8")

CSS_ORDER = ["00-fonts","01-tokens","02-base","04-components","05-patterns","06-motion","07-brand","03-home"]

# ---- CSS with fonts + images inlined ----
def inline_fonts(css):
    def repl(m):
        f = m.group(1).split("/")[-1]
        data = base64.b64encode((WEB/"assets/fonts"/f).read_bytes()).decode()
        return "src:url(data:font/woff2;base64," + data + ") format('woff2-variations')"
    return re.sub(r"src:url\('([^']+\.woff2)'\) format\('woff2-variations'\)", repl, css)

def inline_images(html):
    def repl(m):
        path = m.group(1)
        data = base64.b64encode((WEB/path).read_bytes()).decode()
        return 'src="data:image/svg+xml;base64,' + data + '"'
    def repl_any(m):
        path = m.group(1)
        data = base64.b64encode((WEB/path).read_bytes()).decode()
        return '"data:image/svg+xml;base64,' + data + '"'
    html = re.sub(r'src="(assets/images/[^"]+\.svg)"', repl, html)
    # data layer / meta references ("assets/images/....svg")
    html = re.sub(r'"(assets/images/[^"]+\.svg)"', repl_any, html)
    return html

css = "\n".join(inline_fonts(read(f"assets/css/{n}.css")) for n in CSS_ORDER)
js  = read("assets/js/data/home-data.js") + "\n" + read("assets/js/main.js")

html = read("index.html")
# drop external stylesheet links, inject single style block
html = re.sub(r'<link rel="preload" href="assets/fonts/[^"]+"[^>]*>\n?', "", html)
html = re.sub(r'<link rel="stylesheet" href="assets/css/[^"]+">\n?', "", html)
html = html.replace("</head>", "<style>\n" + css + "\n</style>\n</head>")
# inline scripts
html = re.sub(r'<script src="assets/js/data/home-data\.js"></script>\n?', "", html)
html = re.sub(r'<script src="assets/js/main\.js"></script>', "<script>\n" + js + "\n</script>", html)
# inline images
html = inline_images(html)

# sanity
for marker in ['assets/css/', 'assets/js/', 'assets/images/', 'assets/fonts/']:
    leftovers = re.findall(r'["\']' + marker + r'[^"\']*["\']', html)
    # allow OG image + comments pointing at real asset paths
    leftovers = [l for l in leftovers if "og:image" not in l and "content=" not in l]
    if leftovers:
        print("WARN leftover refs:", leftovers[:4])

OUT.write_text(html, encoding="utf-8")
print(f"Wrote {OUT} ({OUT.stat().st_size/1024:.0f} KB)")
for tag in ["section","div","table","form","ul","li","svg","symbol","article","figure"]:
    o = len(re.findall(rf"<{tag}[\s>]", html)); c = len(re.findall(rf"</{tag}>", html))
    print(f"  <{tag}>: {o}/{c} {'OK' if o==c else '<<< MISMATCH'}")
