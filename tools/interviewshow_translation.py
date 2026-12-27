"""InterviewShow's local translation client. Only 'publish' can write to WordPress."""
import argparse
import json
from pathlib import Path
import re
import ssl
import sys
import urllib.request
import urllib.error

API = "https://interviewshow.com/wp-json/interviewshow/v1/translation-jobs"
KEY = Path.home() / ".config/interviewshow/translation.key"


def read_key():
    if not KEY.is_file():
        raise SystemExit("Interview Show translation key is unavailable.")
    if KEY.is_symlink() or KEY.stat().st_mode & 0o077:
        raise SystemExit("Translation key must be private to its owner.")
    key = KEY.read_text().strip()
    if not re.fullmatch("[a-f0-9]{64}", key):
        raise SystemExit("Unexpected translation key format.")
    return key


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def call(action, **data):
    req = urllib.request.Request(API, json.dumps(dict(data, action=action), ensure_ascii=False).encode(),
        {"Content-Type": "application/json", "X-InterviewShow-Translation-Key": read_key(),
         "User-Agent": "InterviewShow-Translation/1.0"})
    context = ssl.create_default_context(cafile="/etc/ssl/cert.pem")
    opener = urllib.request.build_opener(NoRedirect, urllib.request.HTTPSHandler(context=context))
    try:
        with opener.open(req, timeout=90) as res:
            reply = json.load(res)
            if not isinstance(reply, dict) or ("pending" if action == "queue" else "missing") not in reply:
                raise SystemExit("Unexpected response. Check the queue.")
            return reply
    except urllib.error.HTTPError as e:
        try:
            message = json.load(e).get("message", "")
        except ValueError:
            message = "Non-JSON response"
        raise SystemExit(f"HTTP {e.code}: {message}") from None
    except (urllib.error.URLError, ValueError, TimeoutError) as e:
        raise SystemExit(f"Request failed: {e}. Recheck queue before retrying.") from None


def validate(src, translations):
    if not isinstance(translations, dict) or not src.get("text"):
        raise SystemExit("Expected source segments and a translation object.")
    if set(translations) != set(src["missing"]) or not translations:
        raise SystemExit("Provide exactly the missing languages.")
    for lang, values in translations.items():
        if not isinstance(values, dict) or set(values) != set(src["text"]):
            raise SystemExit(f"Check segment IDs for {lang}.")
        for k, v in values.items():
            original = src["text"][k]
            if not isinstance(v, str) or not v.strip() or v.strip() == "已有译文":
                raise SystemExit(f"Empty {lang} {k}")
            if re.findall(r"⟦\d+⟧", v) != re.findall(r"⟦\d+⟧", original):
                raise SystemExit(f"Check placeholders in {lang} {k}")
            if lang == "en" and re.search(r"[\u4e00-\u9fff]", v):
                raise SystemExit(f"Check untranslated text in {lang} {k}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest="action", required=True)
    sub.add_parser("queue")
    sub.add_parser("source").add_argument("id", type=int)
    for name in ("check", "publish"):
        p = sub.add_parser(name)
        p.add_argument("source", type=Path)
        p.add_argument("translations", type=Path)
    args = parser.parse_args()
    if args.action == "queue":
        result = call("queue")
    elif args.action == "source":
        result = call("source", id=args.id)
    else:
        src = json.loads(args.source.read_text())
        values = json.loads(args.translations.read_text())
        validate(src, values)
        result = {"id": src["id"], "validated": list(values), "segments": len(src["text"])}
        if args.action == "publish":
            fresh = call("source", id=src["id"])
            if not fresh["missing"]:
                result = fresh
            elif any(fresh[k] != src[k] for k in ("version", "text", "missing")):
                raise SystemExit("Source changed. Fetch and review it again.")
            else:
                result = call("publish", id=src["id"], version=src["version"], translations=values)
    print(json.dumps(result, indent=2, ensure_ascii=False))
    if args.action == "publish" and result.get("missing"):
        sys.exit(1)


if __name__ == "__main__":
    main()
