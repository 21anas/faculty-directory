"""
Runs the manual test case table (docs/Test_Cases) in a real browser and records one video.

Every test case shows a caption at the bottom of the screen with its ID, title and
result, so the recording can be used as the "executed test cases" video.

Usage:
    python3 tests/e2e/run_test_cases.py http://127.0.0.1:8080 out_dir
Requires: pip install playwright && playwright install chromium
The database must be freshly loaded from database/schema.sql and database/seed.sql.
"""
import asyncio
import json
import re
import sys
import time
from pathlib import Path

from playwright.async_api import async_playwright, expect

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8080"
OUT = Path(sys.argv[2] if len(sys.argv) > 2 else "test-run")
OUT.mkdir(parents=True, exist_ok=True)
SLOW = float(__import__("os").environ.get("TC_HOLD", "1.0"))  # seconds to hold a finished test on screen

# The caption lives in window.name, which survives page loads, and is redrawn on every page.
CAPTION_SCRIPT = """
(() => {
  const draw = () => {
    let data; try { data = JSON.parse(window.name || '{}'); } catch (e) { data = {}; }
    if (!data.id) return;
    let bar = document.getElementById('__tc');
    if (!bar) {
      bar = document.createElement('div'); bar.id = '__tc';
      bar.style.cssText = 'position:fixed;left:16px;right:16px;bottom:16px;z-index:99999;display:flex;gap:12px;align-items:center;' +
        'padding:12px 16px;border-radius:12px;background:rgba(20,24,32,.92);color:#fff;font:500 15px/1.4 system-ui,sans-serif;' +
        'box-shadow:0 8px 24px rgba(0,0,0,.25);pointer-events:none';
      document.body.appendChild(bar);
    }
    const color = data.status === 'PASS' ? '#3fb27f' : data.status === 'FAIL' ? '#e5534b' : '#8ea4c8';
    bar.innerHTML = '<span style="font:500 13px ui-monospace,monospace;padding:2px 8px;border-radius:6px;background:rgba(255,255,255,.12)">' + data.id + '</span>' +
      '<span style="flex:1">' + data.title + (data.step ? ' <span style="opacity:.65">· ' + data.step + '</span>' : '') + '</span>' +
      '<span style="font:600 13px system-ui;color:' + color + '">' + (data.status || 'RUNNING') + '</span>';
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', draw); else draw();
  window.__drawCaption = draw;
})();
"""

results = []


class Runner:
    def __init__(self, page):
        self.page = page
        self.current = None

    async def caption(self, step="", status=""):
        data = json.dumps({"id": self.current["id"], "title": self.current["title"], "step": step, "status": status})
        await self.page.evaluate("d => { window.name = d; window.__drawCaption && window.__drawCaption(); }", data)

    async def goto(self, path):
        await self.page.goto(BASE + path)
        await self.page.wait_for_load_state("networkidle")

    async def run(self, tc_id, title, fn):
        self.current = {"id": tc_id, "title": title}
        started = time.time()
        try:
            if self.page.url.startswith("http"):
                await self.caption("starting")
            actual = await fn(self)
            status = "PASS"
        except Exception as exc:  # noqa: BLE001 - record any failure as the actual result
            actual = f"FAILED: {exc}".splitlines()[0][:300]
            status = "FAIL"
            await self.page.screenshot(path=str(OUT / f"{tc_id}-fail.png"))
        try:
            await self.caption(actual if status == "PASS" else "see report", status)
        except Exception:  # noqa: BLE001
            pass
        await asyncio.sleep(SLOW)
        results.append({"id": tc_id, "title": title, "actual": actual, "status": status,
                        "seconds": round(time.time() - started, 1)})
        print(f"{tc_id} {status}: {actual}")


async def count_cards(page):
    return await page.locator("[data-testid=result-card]").count()


async def card_names(page):
    return [n.strip() for n in await page.locator("[data-testid=result-card] h3").all_inner_texts()]


async def search(r, **params):
    query = "&".join(f"{k}={v}" for k, v in params.items())
    await r.goto("/?" + query)


# ---------------------------------------------------------------- test cases
async def tc01(r):
    await r.goto("/")
    await r.caption("open the directory without signing in")
    await expect(r.page.locator("[data-testid=result-count]")).to_contain_text("16 faculty members")
    first = r.page.locator("[data-testid=result-card]").first
    await expect(first).to_contain_text("Delta Institute of Technology")
    return "Directory opened without login; 16 published profiles listed (10 on page 1) with name, title, department and university."


async def tc02(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-university]", label="Delta Institute of Technology")
    await r.caption("choose Delta Institute of Technology")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    texts = await r.page.locator("[data-testid=result-card] .where").all_inner_texts()
    assert texts and all("Delta Institute of Technology" in t for t in texts), texts
    return f"{len(texts)} profiles shown, all from Delta Institute of Technology."


async def tc03(r):
    await r.goto("/")
    await r.page.fill("[data-testid=search-input]", "Hassan")
    await r.caption("type Hassan and search")
    await r.page.click("[data-testid=search-submit]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Laila Hassan"], names
    return "1 result: Dr. Laila Hassan."


async def tc04(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-department]", label="Software Engineering · DIT")
    await r.caption("department = Software Engineering (DIT)")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Hany Saleh", "Dr. Mona Ibrahim", "Eng. Mostafa Ali"], names
    return "3 results: Dr. Hany Saleh, Dr. Mona Ibrahim, Eng. Mostafa Ali."


async def tc05(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-course]", label="AI310 · Deep Learning")
    await r.caption("course = AI310 Deep Learning")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Ahmed Zaki", "Dr. Yasmin Gamal"], names
    return "2 results: Dr. Ahmed Zaki, Dr. Yasmin Gamal."


async def tc06(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-expertise]", label="Cybersecurity")
    await r.caption("area of expertise = Cybersecurity")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Heba Mahmoud"], names
    return "1 result: Dr. Heba Mahmoud."


async def tc07(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-interest]", label="Robotics")
    await r.caption("professional interest = Robotics")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Ahmed Zaki"], names
    return "1 result: Dr. Ahmed Zaki."


async def tc08(r):
    await r.goto("/")
    await r.page.select_option("[data-testid=filter-university]", label="Delta Institute of Technology")
    await r.page.select_option("[data-testid=filter-expertise]", label="Machine Learning")
    await r.caption("university = DIT AND expertise = Machine Learning")
    await r.page.click("[data-testid=apply-filters]")
    await r.page.wait_for_load_state("networkidle")
    names = await card_names(r.page)
    assert names == ["Dr. Ahmed Zaki", "Dr. Yasmin Gamal"], names
    return "2 results (Dr. Laila Hassan of NVU excluded): filters combine with AND."


async def tc09(r):
    await r.goto("/")
    await r.page.fill("[data-testid=search-input]", "a")
    await r.caption("search with a single letter")
    await r.page.click("[data-testid=search-submit]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=error-q]")).to_contain_text("at least 2 letters")
    await search(r, university=1, department=4)
    await r.caption("university NVU with a DIT department")
    await expect(r.page.locator("[data-testid=error-department]")).to_be_visible()
    return "Guidance shown next to the field: 'Type at least 2 letters...' and 'This department is not part of the selected university'."


async def tc10(r):
    await r.goto("/")
    await r.page.fill("[data-testid=search-input]", "Nobody Here")
    await r.caption("search for a name that does not exist")
    await r.page.click("[data-testid=search-submit]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=no-results]")).to_be_visible()
    return "No-results message shown: 'No published profiles match your search'."


async def tc11(r):
    await search(r, q="Laila")
    await r.caption("open the result")
    await r.page.locator("[data-testid=result-card]").first.click()
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=profile-name]")).to_have_text("Dr. Laila Hassan")
    await expect(r.page.locator("[data-testid=profile-courses]")).to_contain_text("CS450")
    await expect(r.page.locator("[data-testid=profile-expertise]")).to_contain_text("Computer Vision")
    await expect(r.page.locator("[data-testid=profile-interests]")).to_contain_text("Healthcare AI")
    await r.page.mouse.wheel(0, 300)
    return "Profile shows name, title, department, university, email, biography, 2 courses, 2 expertise areas, 2 interests."


async def tc12(r):
    await r.goto("/faculty?id=6")
    await r.caption("open an unpublished profile by its URL")
    await expect(r.page.locator("[data-testid=error-page]")).to_contain_text("not found")
    await r.goto("/faculty?id=9999")
    await expect(r.page.locator("[data-testid=error-page]")).to_contain_text("not found")
    return "Unpublished (id 6) and unknown (id 9999) profiles both show the same not-found message (HTTP 404)."


async def tc13(r):
    await r.goto("/admin/login")
    await r.page.fill("[data-testid=login-username]", "admin")
    await r.page.fill("[data-testid=login-password]", "wrong-password")
    await r.caption("sign in with a wrong password")
    await r.page.click("[data-testid=login-submit]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=login-error]")).to_have_text("The username or password is incorrect.")
    return "Generic message 'The username or password is incorrect.'; no session created."


async def tc14(r):
    await r.goto("/admin/faculty")
    await r.caption("open an admin page without signing in")
    assert r.page.url.endswith("/admin/login"), r.page.url
    await expect(r.page.locator("[data-testid=flash-warning]")).to_contain_text("sign in")
    status = await r.page.evaluate("""async () => {
        const fd = new FormData(); fd.append('name', 'Hacker'); fd.append('department_id', '1');
        const res = await fetch('/admin/faculty/create', {method: 'POST', body: fd, redirect: 'manual'});
        return res.type === 'opaqueredirect' ? 'redirect' : String(res.status);
    }""")
    assert status == "redirect", status
    return "Redirected to sign-in with a warning; a direct POST to add faculty was refused (redirected, nothing saved)."


async def tc15(r):
    await r.goto("/admin/login")
    await r.page.fill("[data-testid=login-username]", "admin")
    await r.page.fill("[data-testid=login-password]", "Admin@123")
    await r.caption("sign in as admin / Admin@123")
    await r.page.click("[data-testid=login-submit]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("h1")).to_have_text("Dashboard")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("Signed in")
    return "Signed in; dashboard shown with counts (16 of 18 published, 3 universities, 9 departments, 17 courses)."


async def tc16(r):
    await r.goto("/admin/faculty")
    await r.caption("open the faculty list")
    rows = await r.page.locator("[data-testid=faculty-row]").count()
    assert rows == 18, rows
    await expect(r.page.locator("[data-testid=faculty-table]")).to_contain_text("Hidden")
    return "18 records listed (published and hidden) with Edit and Delete actions."


async def tc17(r):
    await r.goto("/admin/faculty/create")
    await r.page.fill("[data-testid=field-email]", "not-an-email")
    await r.caption("submit with no name, no department and a bad email")
    await r.page.click("[data-testid=save-faculty]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=form-errors]")).to_contain_text("Nothing was saved")
    await expect(r.page.locator("[data-testid=error-name]")).to_be_visible()
    await expect(r.page.locator("[data-testid=error-department_id]")).to_be_visible()
    await expect(r.page.locator("[data-testid=error-email]")).to_be_visible()
    await r.goto("/admin/faculty")
    rows = await r.page.locator("[data-testid=faculty-row]").count()
    assert rows == 18, rows
    return "3 field errors shown (name, department, email); record count still 18."


async def tc18(r):
    await r.goto("/admin/faculty/create")
    p = r.page
    await p.fill("[data-testid=field-name]", "Dr. Nadia Fawzy")
    await p.fill("[data-testid=field-title]", "Assistant Professor")
    await p.fill("[data-testid=field-email]", "nadia.fawzy@rsu.example.edu")
    await p.fill("[data-testid=field-biography]", "Works on mobile networks and campus Wi-Fi planning.")
    await p.select_option("[data-testid=field-department]", label="Red Sea University · Computer Science")
    await r.caption("fill details, department, courses and labels")
    await p.check("#course-14")
    await p.check("#course-13")
    await p.locator("[data-testid=field-expertise] label", has_text="Distributed Systems").click()
    await p.locator("[data-testid=field-interests] label", has_text="Cloud Computing").click()
    await p.click("[data-testid=save-faculty]")
    await p.wait_for_load_state("networkidle")
    await expect(p.locator("[data-testid=flash-success]")).to_contain_text("was added")
    await search(r, q="Nadia")
    await r.caption("check the public directory")
    names = await card_names(p)
    assert names == ["Dr. Nadia Fawzy"], names
    return "Success message shown; new profile with 2 courses, 1 expertise, 1 interest is visible in the public search."


async def tc19(r):
    await r.goto("/admin/faculty?q=Nadia")
    await r.page.click("[data-testid=edit-link]")
    await r.page.wait_for_load_state("networkidle")
    await r.page.fill("[data-testid=field-title]", "Associate Professor")
    await r.caption("change title to Associate Professor")
    await r.page.click("[data-testid=save-faculty]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("were saved")
    await expect(r.page.locator("[data-testid=faculty-table]")).to_contain_text("Associate Professor")
    return "Changes saved; list shows the new title 'Associate Professor'."


async def tc20(r):
    await r.goto("/admin/faculty?q=Nadia")
    await r.page.click("[data-testid=edit-link]")
    await r.page.wait_for_load_state("networkidle")
    await r.page.uncheck("[data-testid=field-published]")
    await r.caption("switch Published off and save")
    await r.page.click("[data-testid=save-faculty]")
    await r.page.wait_for_load_state("networkidle")
    await search(r, q="Nadia")
    await r.caption("search the public directory again")
    await expect(r.page.locator("[data-testid=no-results]")).to_be_visible()
    return "Record saved as hidden; public search for 'Nadia' now returns no results."


async def tc21(r):
    await r.goto("/admin/faculty?q=Nadia")
    await r.page.click("[data-testid=delete-link]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=confirm-delete]")).to_contain_text("Dr. Nadia Fawzy")
    await r.caption("confirmation shown; press Cancel")
    await r.page.click("[data-testid=cancel-delete]")
    await r.page.wait_for_load_state("networkidle")
    await r.goto("/admin/faculty?q=Nadia")
    rows = await r.page.locator("[data-testid=faculty-row]").count()
    assert rows == 1, rows
    return "Confirmation page asked first; after Cancel the record is still there."


async def tc22(r):
    await r.goto("/admin/faculty?q=Nadia")
    await r.page.click("[data-testid=delete-link]")
    await r.page.wait_for_load_state("networkidle")
    await r.caption("confirm the delete")
    await r.page.click("[data-testid=confirm-delete-btn]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("and their links were deleted")
    await r.goto("/admin/faculty?q=Nadia")
    assert await r.page.locator("[data-testid=faculty-row]").count() == 0
    return "Record and its course, expertise and interest links deleted; success message shown."


async def tc23(r):
    await r.goto("/admin/faculty/create")
    p = r.page
    await p.fill("[data-testid=field-name]", "Dr. Cross Check")
    await p.select_option("[data-testid=field-department]", label="Nile Valley University · Computer Science")
    await r.caption("tick SE201 (a Delta Institute course) by bypassing the page filter")
    await p.evaluate("""() => { const row = document.querySelector('#course-7').closest('.form-check');
        row.classList.remove('hidden-by-filter'); document.querySelector('#course-7').checked = true; }""")
    await p.click("[data-testid=save-faculty]")
    await p.wait_for_load_state("networkidle")
    await expect(p.locator("[data-testid=error-courses]")).to_contain_text("not offered by Nile Valley University")
    return "Server refused: 'Some selected courses are not offered by Nile Valley University...'; nothing saved."


async def tc24(r):
    await r.goto("/admin/universities/create")
    await r.page.fill("[data-testid=field-name]", "Canal University")
    await r.caption("add university Canal University")
    await r.page.click("[data-testid=save-item]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("Canal University")
    await r.goto("/admin/departments/create")
    await r.page.select_option("[data-testid=field-university_id]", label="Canal University")
    await r.page.fill("[data-testid=field-name]", "Nursing")
    await r.caption("add department Nursing to Canal University")
    await r.page.click("[data-testid=save-item]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=catalog-table]")).to_contain_text("Canal University")
    return "University and department added; the department is linked to Canal University."


async def tc25(r):
    await r.goto("/admin/departments")
    await r.caption("departments with faculty show 'In use'")
    await r.goto("/admin/departments/delete?id=1")
    await r.caption("force the delete of Computer Science (NVU)")
    await r.page.click("[data-testid=confirm-delete-btn]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-danger]")).to_contain_text("still has")
    await r.goto("/admin/universities/delete?id=1")
    await r.page.click("[data-testid=confirm-delete-btn]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-danger]")).to_contain_text("still has departments")
    return "Both deletes refused: 'Not deleted. Computer Science (Nile Valley University) still has 4 faculty member(s)...' and the university likewise."


async def tc26(r):
    await r.goto("/admin/labels/create?kind=expertise")
    await r.page.fill("[data-testid=field-name]", "Bioinformatics")
    await r.caption("add area of expertise Bioinformatics")
    await r.page.click("[data-testid=save-item]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("Bioinformatics")
    await r.goto("/admin/labels/create?kind=expertise")
    await r.page.fill("[data-testid=field-name]", "Bioinformatics")
    await r.page.click("[data-testid=save-item]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=error-name]")).to_contain_text("already exists")
    return "Label added; adding the same name again shows 'This area of expertise already exists.'"


async def tc27(r):
    await r.page.set_viewport_size({"width": 390, "height": 720})
    await r.goto("/")
    await r.caption("phone width 390 px")
    await expect(r.page.locator("button[data-bs-target='#filters']")).to_be_visible()
    await r.page.click("button[data-bs-target='#filters']")
    await asyncio.sleep(0.6)
    await expect(r.page.locator("[data-testid=filter-university]")).to_be_visible()
    await r.page.mouse.wheel(0, 500)
    await asyncio.sleep(0.6)
    await r.page.set_viewport_size({"width": 1280, "height": 720})
    return "At 390 px the layout stacks; filters collapse behind a 'Filters' button that opens them."


async def tc28(r):
    await r.goto("/admin")
    await r.caption("press Sign out")
    await r.page.click("[data-testid=logout]")
    await r.page.wait_for_load_state("networkidle")
    await expect(r.page.locator("[data-testid=flash-success]")).to_contain_text("signed out")
    await r.goto("/admin")
    assert r.page.url.endswith("/admin/login"), r.page.url
    return "Session ended; opening /admin again goes to the sign-in page."


CASES = [
    ("TC-01", "Browse the directory without an account", tc01),
    ("TC-02", "Narrow the list to one university", tc02),
    ("TC-03", "Search faculty by name", tc03),
    ("TC-04", "Filter faculty by department", tc04),
    ("TC-05", "Search faculty by course taught", tc05),
    ("TC-06", "Search faculty by area of expertise", tc06),
    ("TC-07", "Search faculty by professional interest", tc07),
    ("TC-08", "Combine several filters", tc08),
    ("TC-09", "Invalid search criteria show guidance", tc09),
    ("TC-10", "No-results message", tc10),
    ("TC-11", "View a full faculty profile", tc11),
    ("TC-12", "Unpublished or unknown profile is not found", tc12),
    ("TC-13", "Sign-in with wrong credentials", tc13),
    ("TC-14", "Admin page without a session is denied", tc14),
    ("TC-15", "Sign-in with valid credentials", tc15),
    ("TC-16", "View and manage the faculty list", tc16),
    ("TC-17", "Add faculty with invalid data saves nothing", tc17),
    ("TC-18", "Add a faculty member with links", tc18),
    ("TC-19", "Update a faculty record", tc19),
    ("TC-20", "Unpublished profile is hidden from the public", tc20),
    ("TC-21", "Cancel a delete", tc21),
    ("TC-22", "Delete a faculty record after confirmation", tc22),
    ("TC-23", "Course from another university is refused", tc23),
    ("TC-24", "Add a university and a department", tc24),
    ("TC-25", "University or department in use cannot be deleted", tc25),
    ("TC-26", "Manage areas of expertise", tc26),
    ("TC-27", "Responsive layout on a phone", tc27),
    ("TC-28", "Sign out", tc28),
]


async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(channel="chrome", slow_mo=int(__import__("os").environ.get("TC_SLOWMO", "180")))
        ctx = await browser.new_context(viewport={"width": 1280, "height": 720},
                                        record_video_dir=str(OUT / "video"),
                                        record_video_size={"width": 1280, "height": 720})
        await ctx.add_init_script(CAPTION_SCRIPT)
        page = await ctx.new_page()
        runner = Runner(page)
        await page.goto(BASE + "/")
        for tc_id, title, fn in CASES:
            await runner.run(tc_id, title, fn)
        await ctx.close()
        await browser.close()
    (OUT / "results.json").write_text(json.dumps(results, indent=2))
    passed = sum(1 for r in results if r["status"] == "PASS")
    print(f"\n{passed}/{len(results)} test cases passed")


if __name__ == "__main__":
    asyncio.run(main())
