#!/usr/bin/env python3
"""预热并复查 Interview Show 公开文章。默认仅列计划，不访问网络。"""

import argparse
import re
import time
from html.parser import HTMLParser
from http.client import HTTPException, HTTPSConnection
from urllib.parse import quote, unquote


HOST = "interviewshow.com"
ORIGIN = "https://" + HOST
MAX_URLS = 10
MAX_HTML = 2 * 1024 * 1024
LANGUAGES = {None: "zh-cn", "zh-tw": "zh-tw", "en": "en-us"}
# Permalink Manager uses both /slug/ and /oa/slug/ style URLs.
ARTICLE = re.compile(r"(?:(zh-tw|en)/)?(?:(?:oa|vo|guide)/)?([^\W_][\w-]{0,199})/?")
RESERVED = {
    "admin", "login", "logout", "register", "account", "my-account", "dashboard",
    "wp", "xmlrpc", "preview", "feed", "search", "author", "category", "tag", "page",
    "blog", "services", "contactus", "contact_us", "price", "privacypolicy",
    "oa", "vo", "guide", "zh", "zh-tw", "en",
}


def article_path(url):
    """Construct the request path only. No user-supplied authority reaches the client."""
    if url.startswith(ORIGIN + "/"):
        url = url[len(ORIGIN):]
    if url.startswith("/"):
        url = url[1:]
    # An escaped slash must not become a path separator when decoding translated slugs.
    if re.search("%2f", url, re.I):
        raise ValueError("文章路径不能包含编码的斜杠")
    match = ARTICLE.fullmatch(unquote(url, errors="strict"))
    if not match:
        raise ValueError("请使用本站 HTTPS 文章网址或文章路径，不含参数或锚点")
    slug = match[2].lower()
    if slug in RESERVED or slug.startswith("wp-") or slug.isdecimal():
        raise ValueError("只允许公开文章路径")
    return "/" + quote(match[0].rstrip("/")) + "/", LANGUAGES[match[1]]


class Article(HTMLParser):
    def __init__(self):
        super().__init__()
        self.lang = ""
        self.canonical = []
        self.public = False

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == "html":
            self.lang = (attrs.get("lang") or "").lower()
        if tag == "link" and attrs.get("rel") == "canonical":
            self.canonical.append(attrs.get("href") or "")
        # The theme omits the article metadata for password-protected content.
        if tag == "div" and "article-facts" in (attrs.get("class") or "").split():
            self.public = True


def fetch(path, language):
    # No cookies, credentials, proxy configuration, redirects or JavaScript.
    conn = HTTPSConnection(HOST, timeout=15)
    try:
        conn.connect()
        start = time.monotonic()
        conn.request("GET", path, headers={"User-Agent": "InterviewShow-Warmer/1.0", "Accept": "text/html"})
        response = conn.getresponse()
        elapsed = round((time.monotonic() - start) * 1000)
        if response.status != 200 or response.headers.get_content_type() != "text/html":
            raise ValueError(f"未获得文章 HTML，HTTP {response.status}")
        data = response.read(MAX_HTML + 1)
        if len(data) > MAX_HTML:
            raise ValueError("HTML 超过 2 MiB")
        html = data.decode("utf-8")
        cache = response.getheader("X-LiteSpeed-Cache", "").strip().upper()
    finally:
        conn.close()

    article = Article()
    article.feed(html)
    article.close()
    if (not article.public or article.lang != language or len(article.canonical) != 1
            or unquote(article.canonical[0]) != unquote(ORIGIN + path)):
        raise ValueError("公开文章标记、语言或 canonical 不符")
    guest = "guest.vary.php" in html or "<!-- Guest Mode -->" in html
    return cache if cache in ("HIT", "MISS") else "UNKNOWN", elapsed, guest


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__, allow_abbrev=False)
    parser.add_argument("urls", nargs="+", help=f"最多 {MAX_URLS} 条本站公开文章网址或路径")
    parser.add_argument("--execute", action="store_true", help="执行两轮匿名 GET，每次间隔至少 1 秒")
    args = parser.parse_args(argv)
    if len(args.urls) > MAX_URLS:
        parser.error(f"一次最多 {MAX_URLS} 条网址")
    try:
        plan = dict(article_path(url) for url in args.urls)
    except ValueError as error:
        parser.error(str(error))
    if not args.execute:
        print("仅列计划。加 --execute 后执行两轮匿名 GET。")
        for path in plan:
            print(ORIGIN + path)
        return 0

    print("等待时间从发送请求至收到响应头，不含建连。只验证无 Cookie 的匿名缓存。")
    print("若检测到 Guest Mode，仅验证首次访客版本，不验证浏览器刷新后的版本。")
    verified = True
    first = True
    for stage in ("预热", "复查"):
        for path, language in plan.items():
            if not first:
                time.sleep(1)
            first = False
            try:
                cache, elapsed, guest = fetch(path, language)
            except (HTTPException, OSError, ValueError) as error:
                parser.exit(1, f"{stage}停止 {path} {error}\n")
            variant = "Guest Mode" if guest else "未检测到访客脚本"
            print(stage, path, language, variant, cache, f"{elapsed} ms", flush=True)
            if stage == "复查" and cache != "HIT":
                verified = False
    return 0 if verified else 1


if __name__ == "__main__":
    raise SystemExit(main())
