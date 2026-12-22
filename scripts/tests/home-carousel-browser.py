"""Run against construction.local with Python Playwright, Chromium and WebKit."""

from playwright.sync_api import sync_playwright


def check_carousel(engine):
    browser = engine.launch(headless=True)
    page = browser.new_page(device_scale_factor=2)
    # No cover should depend on a late network response.
    page.route("**/*", lambda route: route.abort() if route.request.resource_type == "image" else route.continue_())
    page.goto("http://construction.local/", wait_until="networkidle")
    carousel = page.locator("[data-home-projects-marquee]")
    carousel.locator('[aria-hidden="true"][data-project-slug]').first.wait_for(state="attached")

    for width, height in [(1440, 900), (390, 844), (320, 568), (1024, 768)]:
        page.set_viewport_size({"width": width, "height": height})
        carousel.scroll_into_view_if_needed()
        carousel.evaluate("""async viewport => {
            const frame = () => new Promise(requestAnimationFrame);
            await frame();
            await frame();
            const cards = viewport.querySelectorAll('[data-project-slug]');
            const covers = viewport.querySelectorAll('.construction-home-projects__media img');
            if (!covers.length) throw Error('Expected project covers');

            const end = viewport.scrollWidth;
            for (const delta of [end, -end, 900, 1800, 3200, -1800, -3200]) {
                viewport.scrollLeft += delta;
                // Check even the frame before the scroll handler recenters the strip.
                const bounds = viewport.getBoundingClientRect();
                if (cards[0].getBoundingClientRect().left > bounds.left + 1 ||
                    cards[cards.length - 1].getBoundingClientRect().right < bounds.right - 1) {
                    throw Error('Empty space at the end of the carousel');
                }
                for (const img of covers) {
                    if (!img.complete || !img.naturalWidth) throw Error('Missing cover: ' + img.alt);
                }
                await frame();
            }
        }""")
        print(f"{engine.name} {width}x{height} passed")
    browser.close()


if __name__ == "__main__":
    with sync_playwright() as playwright:
        check_carousel(playwright.chromium)
        check_carousel(playwright.webkit)
