#!/usr/bin/env python3
"""Check public Interview Show translation groups on a local WordPress preview."""

import argparse
from html.parser import HTMLParser
from urllib.parse import urlsplit
from urllib.request import HTTPRedirectHandler, ProxyHandler, build_opener


class NoRedirects(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


class Page(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.lang = ""
        self.canonical = []
        self.links = {}
        self.switch = {}
        self.picker = False
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "html":
            self.lang = attrs.get("lang")
        if tag == "link" and attrs.get("rel") == "canonical":
            self.canonical.append(attrs["href"])
        if tag == "details" and "show-languages" in attrs.get("class", "").split():
            self.picker = True
        if tag == "link" and attrs.get("rel") == "alternate":
            links = self.links
        elif tag == "a" and self.picker:
            links = self.switch
        else:
            return
        lang = attrs.get("hreflang")
        if lang and lang != "x-default":
            key = "en-US" if lang == "en" else lang
            if key in links:
                raise ValueError(f"duplicate hreflang {lang}")
            links[key] = attrs["href"]

    def handle_endtag(self, tag):
        if tag == "details":
            self.picker = False


def check(port, paths):
    base = f"http://127.0.0.1:{port}"
    prefixes = {"zh-CN": "/", "zh-TW": "/zh-tw/", "en-US": "/en/"}
    client = build_opener(ProxyHandler({}), NoRedirects())

    def read(url):
        if not url.startswith(base + "/"):
            raise ValueError(f"unexpected origin {url}")
        with client.open(url, timeout=20) as response:
            return Page(response.read().decode())

    for path in paths:
        source = read(base + path)
        group = source.links
        if group.keys() != prefixes.keys() or group.get("zh-CN") != base + path:
            raise ValueError(f"{path} missing or incorrect translations {group}")
        for lang, url in group.items():
            prefix = prefixes[lang]
            if not urlsplit(url).path.startswith(prefix) or (path == "/" and url != base + prefix):
                raise ValueError(f"{lang} unexpected path {url}")
            page = source if lang == "zh-CN" else read(url)
            if page.lang != lang or page.canonical != [url]:
                raise ValueError(f"{url} lang={page.lang} canonical={page.canonical}")
            if page.links != group or page.switch != {k: v for k, v in group.items() if k != lang}:
                raise ValueError(f"{url} inconsistent hreflang or switcher {page.links} {page.switch}")
        print("OK", path)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--port", type=int, default=8793)
    parser.add_argument("paths", nargs="*", default=["/", "/blog/", "/services/", "/contactus/", "/privacypolicy/"])
    args = parser.parse_args()
    try:
        check(args.port, args.paths)
    except (OSError, ValueError, KeyError) as error:
        parser.exit(1, f"FAIL {error}\n")
