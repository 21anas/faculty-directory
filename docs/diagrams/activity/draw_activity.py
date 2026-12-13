"""
Draws the four activity diagrams (swimlanes, decision and merge nodes, guards)
in standard UML activity notation, as SVG, then converts them to PNG with Chrome.
Usage: python3 draw_activity.py <out_dir>
"""
import asyncio
import sys
from pathlib import Path

NAVY = "#1F3A63"
FILL = "#E9EEF6"
DIA_FILL = "#FFF6D9"
DIA_LINE = "#8A6D1F"
FONT = "DejaVu Sans, Arial, sans-serif"


def text_w(s):
    return max(len(line) for line in s.split("\n")) * 7.6


class Diagram:
    def __init__(self, lanes, width, height):
        self.lanes = lanes  # list of (name, x0, x1)
        self.w, self.h = width, height
        self.parts = []

    def action(self, x, y, label, w=None):
        lines = label.split("\n")
        w = w or text_w(label) + 28
        h = 22 + 18 * len(lines)
        self.parts.append(f'<rect x="{x - w / 2}" y="{y - h / 2}" width="{w}" height="{h}" rx="12" fill="{FILL}" stroke="{NAVY}" stroke-width="1.4"/>')
        y0 = y - (len(lines) - 1) * 9
        for i, line in enumerate(lines):
            self.parts.append(f'<text x="{x}" y="{y0 + i * 18}" text-anchor="middle" dominant-baseline="central" font-size="14">{esc(line)}</text>')
        return (x - w / 2, y - h / 2, x + w / 2, y + h / 2)

    def diamond(self, x, y, r=14):
        self.parts.append(f'<polygon points="{x},{y - r} {x + r},{y} {x},{y + r} {x - r},{y}" fill="{DIA_FILL}" stroke="{DIA_LINE}" stroke-width="1.4"/>')

    def start(self, x, y):
        self.parts.append(f'<circle cx="{x}" cy="{y}" r="11" fill="#111"/>')

    def end(self, x, y):
        self.parts.append(f'<circle cx="{x}" cy="{y}" r="13" fill="white" stroke="#111" stroke-width="1.6"/><circle cx="{x}" cy="{y}" r="8" fill="#111"/>')

    def flow(self, pts, label=None, at=None, anchor="start"):
        d = " ".join(f"{x},{y}" for x, y in pts)
        self.parts.append(f'<polyline points="{d}" fill="none" stroke="{NAVY}" stroke-width="1.4" marker-end="url(#a)"/>')
        if label:
            lx, ly = at
            self.parts.append(f'<text x="{lx}" y="{ly}" text-anchor="{anchor}" font-size="13" font-style="italic" fill="#333">{esc(label)}</text>')

    def svg(self):
        head = [f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.w}" height="{self.h}" viewBox="0 0 {self.w} {self.h}" font-family="{FONT}">',
                f'<defs><marker id="a" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="8" markerHeight="8" orient="auto"><path d="M0,0 L10,5 L0,10 z" fill="{NAVY}"/></marker></defs>',
                f'<rect width="{self.w}" height="{self.h}" fill="white"/>']
        for name, x0, x1 in self.lanes:
            head.append(f'<rect x="{x0}" y="10" width="{x1 - x0}" height="30" fill="{NAVY}"/>')
            head.append(f'<text x="{(x0 + x1) / 2}" y="25" text-anchor="middle" dominant-baseline="central" font-size="15" font-weight="bold" fill="white">{name}</text>')
            head.append(f'<rect x="{x0}" y="10" width="{x1 - x0}" height="{self.h - 20}" fill="none" stroke="{NAVY}" stroke-width="1.4"/>')
        return "\n".join(head + self.parts + ["</svg>"])


def esc(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;").replace('"', "&quot;")


LANES = lambda a, b: [(a, 10, 350), (b, 350, 890)]
A, S, R, LOOP = 180, 540, 770, 875  # admin centre, system centre, side column, loop-back line
AW, SW, RW = 220, 250, 170          # box widths per column


def search():
    d = Diagram(LANES("Visitor", "System"), 900, 760)
    d.start(A, 70)
    d.flow([(A, 81), (A, 104)])
    d.diamond(A, 118)
    d.flow([(A, 132), (A, 158)])
    d.action(A, 180, "Enter name and / or\nselect filters", w=AW)
    d.flow([(A, 209), (A, 235)])
    d.action(A, 255, "Submit search", w=AW)
    d.flow([(A, 275), (A, 310), (S - SW / 2, 310)])
    d.action(S, 310, "Validate criteria", w=SW)
    d.flow([(S, 330), (S, 366)])
    d.diamond(S, 380)
    d.flow([(S + 14, 380), (R - RW / 2, 380)], "[criteria invalid]", (S + 22, 372))
    d.action(R, 380, "Show validation\nguidance", w=RW)
    d.flow([(R + RW / 2, 380), (LOOP, 380), (LOOP, 118), (A + 14, 118)])
    d.flow([(S, 394), (S, 452)], "[criteria valid]", (S - 8, 428), "end")
    d.action(S, 475, "Query published faculty\nusing the selected filters", w=SW)
    d.flow([(S, 504), (S, 531)])
    d.diamond(S, 545)
    d.flow([(S, 559), (S, 595)], "[matches found]", (S - 8, 580), "end")
    d.action(S, 615, "Display matching results", w=SW)
    d.flow([(S + 14, 545), (R - RW / 2, 545)], "[no matches]", (S + 22, 537))
    d.action(R, 545, "Display no-results\nmessage", w=RW)
    d.flow([(S, 635), (S, 666)])
    d.flow([(R, 574), (R, 680), (S + 14, 680)])
    d.diamond(S, 680)
    d.flow([(S, 694), (S, 714)])
    d.end(S, 728)
    return d


def add():
    d = Diagram(LANES("Administrator", "System"), 900, 880)
    d.start(A, 70)
    d.flow([(A, 81), (A, 102)])
    d.action(A, 122, "Open the add faculty form", w=AW)
    d.flow([(A, 142), (A, 180), (S - 14, 180)])
    d.diamond(S, 180)
    d.flow([(S + 14, 180), (R - RW / 2, 180)], "[not signed in]", (S + 22, 172))
    d.action(R, 180, "Redirect to sign-in", w=RW)
    d.flow([(R, 200), (R, 226)])
    d.end(R, 240)
    d.flow([(S, 194), (S, 250)], "[signed in]", (S - 8, 226), "end")
    d.action(S, 270, "Show the form", w=SW)
    d.flow([(S, 290), (S, 315), (A, 315), (A, 346)])
    d.diamond(A, 360)
    d.flow([(A, 374), (A, 401)])
    d.action(A, 432, "Enter details, department,\ncourses, expertise\nand interests", w=AW)
    d.flow([(A, 463), (A, 493)])
    d.action(A, 513, "Submit", w=AW)
    d.flow([(A, 533), (A, 575), (S - SW / 2, 575)])
    d.action(S, 575, "Validate fields and links", w=SW)
    d.flow([(S, 595), (S, 631)])
    d.diamond(S, 645)
    d.flow([(S + 14, 645), (R - RW / 2, 645)], "[data invalid]", (S + 22, 637))
    d.action(R, 645, "Show field errors\n(nothing saved)", w=RW)
    d.flow([(R + RW / 2, 645), (LOOP, 645), (LOOP, 360), (A + 14, 360)])
    d.flow([(S, 659), (S, 698)], "[data valid]", (S - 8, 682), "end")
    d.action(S, 720, "Save faculty and links\nin one transaction", w=SW)
    d.flow([(S, 749), (S, 777)])
    d.action(S, 797, "Show success message", w=SW)
    d.flow([(S, 817), (S, 836)])
    d.end(S, 850)
    return d


def delete():
    d = Diagram(LANES("Administrator", "System"), 900, 640)
    d.start(A, 70)
    d.flow([(A, 81), (A, 102)])
    d.action(A, 122, "Select delete for a record", w=AW)
    d.flow([(A, 142), (A, 180), (S - 14, 180)])
    d.diamond(S, 180)
    d.flow([(S + 14, 180), (R - 95, 180)], "[not found]", (S + 22, 172))
    d.action(R, 180, "Show not-found message", w=190)
    d.flow([(R, 200), (R, 226)])
    d.end(R, 240)
    d.flow([(S, 194), (S, 250)], "[found]", (S - 8, 226), "end")
    d.action(S, 270, "Ask for confirmation", w=SW)
    d.flow([(S, 290), (S, 320), (A, 320), (A, 346)])
    d.diamond(A, 360)
    d.flow([(A + 14, 360), (S - SW / 2, 360)], "[confirm]", (A + 22, 352))
    d.action(S, 360, "Delete the record and\nits junction rows", w=SW)
    d.flow([(S, 389), (S, 420)])
    d.action(S, 440, "Show success message", w=SW)
    d.flow([(S, 460), (S, 516)])
    d.flow([(A, 374), (A, 530), (S - 14, 530)], "[cancel]", (A + 8, 450))
    d.diamond(S, 530)
    d.flow([(S, 544), (S, 574)])
    d.end(S, 588)
    return d


def login():
    d = Diagram(LANES("Administrator", "System"), 900, 640)
    d.start(A, 70)
    d.flow([(A, 81), (A, 104)])
    d.diamond(A, 118)
    d.flow([(A, 132), (A, 158)])
    d.action(A, 180, "Enter username\nand password", w=AW)
    d.flow([(A, 209), (A, 235)])
    d.action(A, 255, "Submit", w=AW)
    d.flow([(A, 275), (A, 310), (S - SW / 2, 310)])
    d.action(S, 310, "Check the credentials", w=SW)
    d.flow([(S, 330), (S, 366)])
    d.diamond(S, 380)
    d.flow([(S + 14, 380), (R - RW / 2, 380)], "[invalid]", (S + 22, 372))
    d.action(R, 380, "Show generic\nerror message", w=RW)
    d.flow([(R + RW / 2, 380), (LOOP, 380), (LOOP, 118), (A + 14, 118)])
    d.flow([(S, 394), (S, 455)], "[valid]", (S - 8, 428), "end")
    d.action(S, 475, "Create a protected session", w=SW)
    d.flow([(S, 495), (S, 525)])
    d.action(S, 545, "Show the dashboard", w=SW)
    d.flow([(S, 565), (S, 590)])
    d.end(S, 604)
    return d


async def main(out):
    from playwright.async_api import async_playwright
    out = Path(out)
    diagrams = {"02_activity_search": search(), "03_activity_add": add(), "04_activity_delete": delete(), "05_activity_login": login()}
    async with async_playwright() as p:
        b = await p.chromium.launch(channel="chrome")
        for name, d in diagrams.items():
            (out / f"{name}.svg").write_text(d.svg())
            pg = await b.new_page(viewport={"width": d.w, "height": d.h}, device_scale_factor=2)
            await pg.set_content(f"<html><body style='margin:0'>{d.svg()}</body></html>")
            await pg.screenshot(path=str(out / f"{name}.png"))
            await pg.close()
        await b.close()


if __name__ == "__main__":
    asyncio.run(main(sys.argv[1]))
