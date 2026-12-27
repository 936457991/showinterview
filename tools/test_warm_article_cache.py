"""Offline tests for the two-pass warmup. Never connect to the production host."""

import importlib.util
import unittest
from contextlib import redirect_stderr, redirect_stdout
from email.message import Message
from io import StringIO
from pathlib import Path
from unittest.mock import Mock, patch


spec = importlib.util.spec_from_file_location("warmer", Path(__file__).with_name("warm-article-cache.py"))
warmer = importlib.util.module_from_spec(spec)
spec.loader.exec_module(warmer)
PATH = "/oa/coinbase-swe-intern-oa/"


def response(cache="hit", status=200, lang="zh-CN", path=PATH, public=True):
    headers = Message()
    headers["Content-Type"] = "text/html; charset=utf-8"
    if cache:
        headers["X-LiteSpeed-Cache"] = cache
    metadata = '<div class="article-facts"></div>' if public else ""
    body = f'<html lang="{lang}"><link rel="canonical" href="{warmer.ORIGIN}{path}">{metadata}</html>'
    item = Mock(status=status, headers=headers, getheader=headers.get)
    item.read.return_value = (body + "<!-- Guest Mode -->").encode()
    return item


class WarmArticleTests(unittest.TestCase):
    def setUp(self):
        self.connection = self.enterContext(patch.object(warmer, "HTTPSConnection"))
        self.sleep = self.enterContext(patch.object(warmer.time, "sleep"))
        self.out = self.enterContext(redirect_stdout(StringIO()))
        self.enterContext(redirect_stderr(StringIO()))
        self.client = self.connection.return_value

    def test_dry_run_deduplicates_and_preserves_locales(self):
        self.assertEqual(warmer.main([PATH, warmer.ORIGIN + PATH, "zh-tw/vo/面試/", "/en/guide/test"]), 0)
        self.assertEqual(self.out.getvalue().count(PATH), 1)
        self.assertIn("/zh-tw/vo/%E9%9D%A2%E8%A9%A6/", self.out.getvalue())
        self.assertIn("/en/guide/test/", self.out.getvalue())
        self.connection.assert_not_called()

    def test_validate_entire_batch_before_first_request(self):
        for bad in ["/", "http://interviewshow.com/test", "//other.example/test", "/en/wp-admin/",
                    "/wp-login.php", "/%77p%2dlogin/", "/zh-tw/login/", "services/", "/wp-json/",
                    "/oa/../account/", "/oa/%2fadmin/", "/oa/foo%252f", "/oa/test?preview=1",
                    "/test/#anything", "/bad\npath", "https://interviewshow.com@other.example/test/"]:
            with self.subTest(bad=bad), self.assertRaises(SystemExit):
                warmer.main(["--execute", PATH, bad])
        with self.assertRaises(SystemExit):
            warmer.main(["--execute"] + [PATH] * (warmer.MAX_URLS + 1))
        self.connection.assert_not_called()

    def test_two_paced_gets_without_credentials(self):
        self.client.getresponse.side_effect = [response(cache="miss"), response()]
        self.assertEqual(warmer.main(["--execute", PATH]), 0)
        self.assertEqual(self.connection.call_count, 2)
        self.sleep.assert_called_once_with(1)
        for call in self.client.request.call_args_list:
            self.assertEqual(call.args, ("GET", PATH))
            self.assertEqual(set(call.kwargs["headers"]), {"User-Agent", "Accept"})
        self.assertIn("Guest Mode MISS", self.out.getvalue())
        self.assertIn("Guest Mode HIT", self.out.getvalue())

    def test_redirect_rate_limit_and_wrong_page_stop_immediately(self):
        for item in (response(status=302), response(status=429), response(path="/other/"),
                     response(lang="en-US"), response(public=False)):
            self.client.reset_mock()
            self.client.getresponse.return_value = item
            with self.assertRaises(SystemExit) as exc:
                warmer.main(["--execute", PATH])
            self.assertEqual(exc.exception.code, 1)
            self.client.request.assert_called_once()
            self.client.close.assert_called_once()

    def test_unknown_or_missed_second_response_is_not_success(self):
        for state in (None, "miss"):
            self.client.getresponse.side_effect = [response(), response(cache=state)]
            self.assertEqual(warmer.main(["--execute", PATH]), 1)


if __name__ == "__main__":
    unittest.main()
