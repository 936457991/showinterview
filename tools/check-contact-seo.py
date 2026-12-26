#!/usr/bin/env python3
"""Compare two local WordPress contact page snapshots. Never fetch URLs or run JS.

Usage: python3 tools/check-contact-seo.py before.html after.html
Exit codes: 0 equal, 1 differences, 2 unreadable or invalid snapshot.
Use two captures from the same layer (WordPress or CDN). Protected email
placeholders can only be compared as displayed, not as underlying addresses.
"""

import argparse
import difflib
import json
import sys
from html.parser import HTMLParser
from pathlib import Path


def clean(value):
    return " ".join(value.split())


def stable_schema(value, key=""):
    """Ignore publication timestamps and graph order, not breadcrumb positions."""
    if isinstance(value, dict):
        return {k: stable_schema(v, k) for k, v in value.items()
                if k not in {"dateModified", "datePublished", "dateCreated", "uploadDate"}}
    if isinstance(value, list):
        items = [stable_schema(v) for v in value]
        if key == "@graph":
            items.sort(key=lambda v: json.dumps(v, sort_keys=True))
        return items
    return value


class ContactPage(HTMLParser):
    # Only the content wrapper anchors the comparison. Column, grid, and card
    # wrappers inside it may change without affecting the contact information.
    blocks = {"address", "article", "br", "div", "li", "p", "section", "td", "tr", "ul"}
    headings = {"h1", "h2", "h3", "h4", "h5", "h6"}
    ignored = {"script", "style", "svg", "template", "noscript"}
    void = set("area base br col embed hr img input link meta param source track wbr".split())

    def __init__(self):
        super().__init__()
        self.stack = []
        self.depth = None
        self.containers = 0
        self.copy = []
        self.capture = None
        self.ld = None
        self.protected = False
        self.fields = {k: [] for k in (
            "title", "description", "robots", "canonical", "H1–H6",
            "JSON-LD", "正文链接", "正文图片",
        )}

    def handle_starttag(self, tag, attrs):
        a = {name: value or "" for name, value in attrs}
        skip = any(ancestor in self.ignored for ancestor in self.stack)
        if tag not in self.void:
            self.stack.append(tag)
        if skip:
            return
        if tag == "script" and a.get("type", "").lower().split(";")[0].strip() == "application/ld+json":
            self.ld = []
        if tag == "meta":
            name = a.get("name", "").lower()
            if name in ("description", "robots"):
                self.fields[name].append(clean(a.get("content", "")))
        if tag == "link" and "canonical" in a.get("rel", "").lower().split():
            self.fields["canonical"].append(a.get("href"))
        if self.depth is None and ("entry-content" in a.get("class", "").split()
                                   or "data-contact-content" in a):
            self.containers += 1
            self.depth = len(self.stack)
        if tag == "title" or tag in self.headings:
            self.capture = (tag, [])
        if self.depth is None:
            return
        if tag in self.blocks:
            self.copy.append(" ")
        if tag == "a":
            self.fields["正文链接"].append({
                "href": a.get("href"), "rel": sorted(a.get("rel", "").lower().split()),
                "target": a.get("target"), "title": a.get("title"),
            })
        elif tag == "img":
            self.fields["正文图片"].append({
                "src": a.get("data-src") or a.get("src"), "alt": a.get("alt"),
                "srcset": a.get("data-srcset") or a.get("srcset"),
            })
        if "data-cfemail" in a:
            self.protected = True

    def handle_data(self, data):
        if self.ld is not None:
            self.ld.append(data)
        elif not any(tag in self.ignored for tag in self.stack):
            if self.capture:
                self.capture[1].append(data)
            if self.depth is not None:
                self.copy.append(data)

    def handle_endtag(self, tag):
        if tag not in self.stack:
            return
        if tag == "script" and self.ld is not None:
            node = json.loads("".join(self.ld))
            if not isinstance(node, (dict, list)) or not node:
                raise ValueError("JSON-LD 应为非空对象或数组")
            self.fields["JSON-LD"].append(stable_schema(node))
            self.ld = None
        if self.capture and self.capture[0] == tag:
            text = clean("".join(self.capture[1]))
            if tag == "title":
                self.fields["title"].append(text)
            else:
                self.fields["H1–H6"].append([tag, text])
            self.capture = None
        # WordPress minification may elide end tags such as </li>.
        del self.stack[len(self.stack) - 1 - self.stack[::-1].index(tag):]
        if self.depth is not None:
            if tag in self.blocks:
                self.copy.append(" ")
            if len(self.stack) < self.depth:
                self.depth = None

    def snapshot(self, path):
        self.feed(path.read_text(encoding="utf-8-sig"))
        self.close()
        self.fields["正文文案"] = clean("".join(self.copy))
        if self.containers != 1 or not self.fields["正文文案"] or self.depth is not None:
            raise ValueError("需要唯一、非空且完整的 .entry-content 或 [data-contact-content] 正文容器")
        if not self.fields["title"] or not self.fields["H1–H6"]:
            raise ValueError("页面缺少 title 或标题，无法核实快照")
        if self.ld is not None:
            raise ValueError("JSON-LD 脚本未闭合")
        if self.protected:
            print(f"提示：{path.name} 中邮箱已被 CDN 隐藏，仅核对可见占位和链接。", file=sys.stderr)
        return self.fields


def render(value):
    return json.dumps(value, ensure_ascii=False, indent=2, sort_keys=True).splitlines()


def main():
    parser = argparse.ArgumentParser(description="只读比较两份本地联系页 HTML，不执行脚本或访问网络。")
    parser.add_argument("before", type=Path)
    parser.add_argument("after", type=Path)
    args = parser.parse_args()
    snapshots = []
    try:
        for path in (args.before, args.after):
            if not path.is_file():
                raise ValueError("请提供本地 HTML 文件")
            snapshots.append(ContactPage().snapshot(path))
    except (OSError, ValueError) as exc:
        parser.error(f"{path}: {exc}")

    before, after = snapshots
    changed = [key for key in before if before[key] != after[key]]
    for key in changed:
        print(f"差异：{key}")
        print("\n".join(difflib.unified_diff(
            render(before[key]), render(after[key]), "改版前", "改版后", n=1, lineterm="",
        )))
    if changed:
        print(f"未通过，{len(changed)} 项不同。")
        return 1
    print("通过，以下项目一致（JSON-LD 忽略日期字段）：", "、".join(before))
    return 0


if __name__ == "__main__":
    sys.exit(main())
