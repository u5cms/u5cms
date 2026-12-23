"""Exercise V-NG's address comparison with invented redirects on loopback."""
import os
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from threading import Thread
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[1]
OLD = '/index.php?c=walks&l=en&tag=red&tag=blue'
NEW = OLD.replace('walks', 'trails')
STATIC = ('/u5admin/page-routes.html', '/tests/page-routes.html')


class Visitor(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def do_GET(self):
        path = self.path.split('?')[0]
        if path in STATIC:
            body = (ROOT / path[1:]).read_bytes()
        elif self.path == OLD:
            self.server.visits.append(self.path)
            self.send_response(301)
            self.send_header('Cache-Control', 'no-cache')
            self.send_header('Location', self.server.destination)
            self.end_headers()
            return
        elif self.path in (NEW, NEW.replace('&tag=red', '')):
            self.server.visits.append(self.path)
            body = b'<h1>Trails</h1><div style="height:120vh"></div><h2 id="hill">Hill</h2><h2 id="lake">Lake</h2>'
        else:
            self.send_error(404)
            return
        self.send_response(200)
        self.send_header('Content-Type', 'text/html; charset=utf-8')
        self.end_headers()
        self.wfile.write(body)


def run(browser, server):
    base = 'http://127.0.0.1:' + str(server.server_port)
    editor = browser.new_page(viewport={'width': 320, 'height': 700})
    editor.set_default_timeout(10000)
    editor.goto(base + STATIC[1])
    editor.wait_for_selector('body[data-result]')
    print(editor.inner_text('#status'))
    assert editor.get_attribute('body', 'data-result') == 'pass', editor.inner_text('#results')
    editor.goto(base + STATIC[0])
    editor.locator('summary').first.click()
    editor.fill('#site', base + '/index.php?c=home&l=en')
    editor.set_input_files('#files', [
        {'name': name + '.html', 'mimeType': 'text/html',
         'buffer': ('<main id="content">' + html + '</main>').encode()}
        for name, html in [('home', '<a href="?c=walks&l=en">Walks</a>'), ('walks', 'Walks')]
    ])
    editor.click('#load')
    editor.wait_for_function("document.querySelector('#load-status').textContent.includes('Loaded')")
    editor.locator('#rename summary').click()
    editor.select_option('#old-name', label='walks')
    editor.fill('#new-name', 'trails')
    editor.click('#try-name')
    editor.fill('#bookmark', base + OLD + '#hill')
    assert editor.inner_text('#arrival') == 'One hop · ' + base + NEW + '#hill'
    for destination, heading, expected in [
        (NEW, 'Hill', 'Address matches'),
        (NEW.replace('&tag=red', ''), 'Hill', 'Check: other query parameters or their order.'),
        (NEW + '#lake', 'Lake', 'Check: fragment.'),
        (NEW, 'Hill', 'Address matches'),
    ]:
        server.destination = destination
        server.visits = []
        visitor = browser.new_page()
        response = visitor.goto(base + OLD + '#hill')
        first = response.request.redirected_from
        assert response.status == 200 and first and first.redirected_from is None
        assert first.response().status == 301 and first.response().headers['location'] == destination
        assert server.visits == [OLD, destination.split('#')[0]]
        assert visitor.inner_text('h2:target') == heading
        assert visitor.locator('h2:target').evaluate('(h) => h.getBoundingClientRect().bottom <= innerHeight')
        editor.fill('#observed', visitor.url)
        assert editor.inner_text('#comparison').startswith(expected), editor.inner_text('#comparison')
        assert editor.evaluate('document.documentElement.scrollWidth <= innerWidth')
        print(heading, editor.inner_text('#comparison'))
        visitor.close()


if __name__ == '__main__':
    if not __debug__:
        raise SystemExit('Run without Python optimisation so that checks are enabled.')
    with ThreadingHTTPServer(('127.0.0.1', 0), Visitor) as server, sync_playwright() as pw:
        Thread(target=server.serve_forever, daemon=True).start()
        try:
            browser = pw.chromium.launch(executable_path=os.getenv('CHROMIUM'))
            print(browser.version)
            run(browser, server)
            browser.close()
        finally:
            server.shutdown()
