"""Exercise the shared project modal on construction.local with Python Playwright."""

from playwright.sync_api import expect, sync_playwright


def open_gallery(page, path):
    page.goto("http://construction.local" + path, wait_until="networkidle")
    selector = ".construction-home-projects__card:not([aria-hidden])" if path == "/" else ".construction-project-card"
    for card in page.locator(selector).all():
        if path == "/":
            urls = card.locator("[data-images]").evaluate("el => JSON.parse(el.dataset.images).map(i => i.full)")
            trigger = card.locator("[data-project-open]")
        else:
            urls = card.locator("a.construction-lightbox").evaluate_all("links => links.map(a => a.href)")
            trigger = card
        if len(urls) >= 3:
            trigger.click()
            stage = page.locator(".construction-project-viewer__stage")
            expect(stage).to_be_visible()
            return stage, urls
    raise AssertionError("This check requires a project with at least three photos")


def check_photo(stage, urls, index):
    selected = stage.page.locator(".construction-project-viewer__thumb.is-active")
    expect(selected).to_have_attribute("data-image-index", str(index % len(urls)))
    photo = stage.locator("img")
    expect(photo).to_have_count(1)
    expect(photo).to_have_attribute("src", urls[index])
    assert photo.evaluate("async el => { await el.decode(); return el.naturalWidth > 0 }")
    assert abs(photo.bounding_box()["x"] - stage.bounding_box()["x"]) < 1


def check_mouse(browser, path):
    page = browser.new_page(viewport={"width": 1440, "height": 900})
    stage, urls = open_gallery(page, path)
    check_photo(stage, urls, 0)
    box = stage.bounding_box()
    x, y = box["x"] + box["width"] / 2, box["y"] + box["height"] / 2

    def drag(*offsets):
        page.mouse.move(x, y)
        page.mouse.down()
        for dx in offsets:
            page.mouse.move(x + dx, y, steps=4)
        # Both photos should follow the pointer before release.
        current, incoming = stage.locator("img").all()
        assert abs(current.bounding_box()["x"] - box["x"] - dx) < 1
        assert abs(abs(incoming.bounding_box()["x"] - current.bounding_box()["x"]) - box["width"]) < 1
        page.mouse.up()

    drag(-12)
    check_photo(stage, urls, 0)
    drag(-155)
    check_photo(stage, urls, 1)
    drag(-110, 150)
    check_photo(stage, urls, 0)
    drag(160)
    check_photo(stage, urls, -1)
    drag(-165)
    check_photo(stage, urls, 0)
    page.locator('[data-nav="next"]').click()
    page.keyboard.press("ArrowRight")
    check_photo(stage, urls, 2)
    page.locator('[data-image-index="0"]').click()
    check_photo(stage, urls, 0)
    page.keyboard.press("Escape")
    expect(stage).to_be_hidden()
    page.close()


def check_touch(browser, path):
    page = browser.new_page(viewport={"width": 390, "height": 450}, is_mobile=True, has_touch=True)
    stage, urls = open_gallery(page, path)
    check_photo(stage, urls, 0)
    box = stage.bounding_box()
    client = page.context.new_cdp_session(page)

    def swipe(dx, dy=0, cancel=False):
        for i in range(7):
            point = {"x": box["x"] + box["width"] / 2 + dx * i / 6, "y": box["y"] + 125 + dy * i / 6}
            client.send("Input.dispatchTouchEvent", {"type": "touchMove" if i else "touchStart", "touchPoints": [point]})
        client.send("Input.dispatchTouchEvent", {"type": "touchCancel" if cancel else "touchEnd", "touchPoints": []})

    swipe(-120)
    check_photo(stage, urls, 1)
    swipe(120, cancel=True)
    check_photo(stage, urls, 1)
    swipe(120)
    check_photo(stage, urls, 0)
    swipe(2, -95)
    page.wait_for_function("document.querySelector('.construction-project-modal__dialog').scrollTop > 0")
    check_photo(stage, urls, 0)
    page.close()


if __name__ == "__main__":
    with sync_playwright() as playwright:
        for engine in (playwright.chromium, playwright.webkit):
            browser = engine.launch()
            for path in ("/", "/projekti/"):
                check_mouse(browser, path)
                if engine == playwright.chromium:
                    check_touch(browser, path)
                print(engine.name, path, "passed")
            browser.close()
