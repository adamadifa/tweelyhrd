#!/usr/bin/env python3
"""Fetch public video metadata (title, author, views, likes, thumbnail) from a URL."""

import html
import http.cookiejar
import json
import re
import shutil
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request


USER_AGENT = (
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) "
    "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
)


def detect_platform(url: str) -> str:
    host = (urllib.parse.urlparse(url).hostname or "").lower()
    if "tiktok.com" in host:
        return "tiktok"
    if "youtube.com" in host or "youtu.be" in host:
        return "youtube"
    if "instagram.com" in host:
        return "instagram"
    if "shopee." in host:
        return "shopee"
    return "other"


def try_yt_dlp(url: str):
    # 1. Coba CLI binary yt-dlp (mis. dari Homebrew /opt/homebrew/bin/yt-dlp)
    yt_bin = shutil.which("yt-dlp") or ("/opt/homebrew/bin/yt-dlp" if shutil.which("/opt/homebrew/bin/yt-dlp") else None)
    if yt_bin:
        try:
            proc = subprocess.run(
                [yt_bin, "-J", "--no-warnings", "--no-playlist", "--skip-download", url],
                capture_output=True,
                text=True,
                timeout=14,
                errors="ignore",
            )
            if proc.returncode == 0 and proc.stdout.strip():
                info = json.loads(proc.stdout)
                if isinstance(info, dict):
                    return {
                        "ok": True,
                        "platform": detect_platform(info.get("webpage_url") or url),
                        "title": (info.get("title") or info.get("description") or "")[:250],
                        "author": (info.get("uploader") or info.get("channel") or "")[:100],
                        "views": int(info.get("view_count") or 0),
                        "likes": int(info.get("like_count") or 0),
                        "thumbnail": info.get("thumbnail") or "",
                        "source": "yt_dlp",
                        "error": None,
                    }
        except Exception:
            pass

    # 2. Fallback modul Python yt_dlp jika terpasang
    try:
        import yt_dlp  # type: ignore
    except Exception:
        return None

    try:
        opts = {
            "quiet": True,
            "no_warnings": True,
            "skip_download": True,
            "noplaylist": True,
            "socket_timeout": 10,
        }
        with yt_dlp.YoutubeDL(opts) as ydl:
            info = ydl.extract_info(url, download=False)
            if not info:
                return None
            return {
                "ok": True,
                "platform": detect_platform(info.get("webpage_url") or url),
                "title": info.get("title") or info.get("description") or "",
                "author": info.get("uploader") or info.get("channel") or "",
                "views": int(info.get("view_count") or 0),
                "likes": int(info.get("like_count") or 0),
                "thumbnail": info.get("thumbnail") or "",
                "source": "yt_dlp",
                "error": None,
            }
    except Exception:
        return None


def http_get(url: str, timeout: int = 10):
    if shutil.which("curl"):
        marker = "\n__FINAL_URL__:"
        proc = subprocess.run(
            [
                "curl",
                "-sL",
                "--max-time",
                str(timeout),
                "-A",
                USER_AGENT,
                "-H",
                "Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7",
                "-w",
                f"{marker}%{{url_effective}}",
                url,
            ],
            capture_output=True,
            text=True,
            errors="ignore",
        )
        if proc.returncode == 0 and marker in proc.stdout:
            raw, final_url = proc.stdout.rsplit(marker, 1)
            return final_url.strip(), raw[:2_500_000]

    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": USER_AGENT,
            "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
            "Accept-Language": "id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7",
        },
    )
    with opener.open(req, timeout=timeout) as resp:
        final_url = resp.geturl()
        raw = resp.read(2_500_000).decode("utf-8", errors="ignore")
        return final_url, raw


def extract_og(raw: str) -> dict:
    def find_meta(prop: str) -> str:
        patterns = [
            rf'<meta[^>]+(?:property|name)=["\']{re.escape(prop)}["\'][^>]+content=["\']([^"\']*)["\']',
            rf'<meta[^>]+content=["\']([^"\']*)["\'][^>]+(?:property|name)=["\']{re.escape(prop)}["\']',
        ]
        for pat in patterns:
            m = re.search(pat, raw, re.IGNORECASE)
            if m:
                return html.unescape(m.group(1)).strip()
        return ""

    title = find_meta("og:title") or find_meta("twitter:title")
    if not title:
        m = re.search(r"<title[^>]*>(.*?)</title>", raw, re.IGNORECASE | re.DOTALL)
        if m:
            title = html.unescape(re.sub(r"\s+", " ", m.group(1))).strip()

    return {
        "title": title,
        "thumbnail": find_meta("og:image") or find_meta("twitter:image"),
        "description": find_meta("og:description") or find_meta("description"),
    }


def fetch_oembed(endpoint: str):
    try:
        _, raw = http_get(endpoint, timeout=8)
        return json.loads(raw)
    except Exception:
        return None


def parse_tiktok(url: str) -> dict:
    title = ""
    author = ""
    views = 0
    likes = 0
    thumbnail = ""
    source = "tiktok_html"
    final_url = url

    try:
        final_url, raw = http_get(url, timeout=10)
        m = re.search(
            r'<script[^>]+id=["\']__UNIVERSAL_DATA_FOR_REHYDRATION__["\'][^>]*>(.*?)</script>',
            raw,
            re.DOTALL,
        )
        if m:
            data = json.loads(m.group(1))
            detail = (
                data.get("__DEFAULT_SCOPE__", {})
                .get("webapp.video-detail", {})
                .get("itemInfo", {})
                .get("itemStruct", {})
            )
            if detail:
                title = detail.get("desc") or ""
                stats = detail.get("stats") or {}
                views = int(stats.get("playCount") or 0)
                likes = int(stats.get("diggCount") or 0)
                auth = detail.get("author") or {}
                author = auth.get("nickname") or auth.get("uniqueId") or ""
                video = detail.get("video") or {}
                thumbnail = video.get("cover") or ""

        if not views:
            m_play = re.search(r'"playCount"\s*:\s*(\d+)', raw)
            if m_play:
                views = int(m_play.group(1))

        if not title:
            og = extract_og(raw)
            title = og.get("title", "")
            thumbnail = thumbnail or og.get("thumbnail", "")
    except Exception:
        pass

    if not title:
        oe = fetch_oembed(
            "https://www.tiktok.com/oembed?url=" + urllib.parse.quote(final_url, safe="")
        )
        if oe:
            title = oe.get("title") or ""
            author = author or oe.get("author_name") or ""
            thumbnail = thumbnail or oe.get("thumbnail_url") or ""
            source = "oembed"

    return {
        "ok": bool(title or views),
        "platform": "tiktok",
        "title": title[:250],
        "author": author[:100],
        "views": views,
        "likes": likes,
        "thumbnail": thumbnail,
        "source": source if views > 0 else ("oembed" if title else "none"),
        "error": None if (title or views) else "Metadata TikTok tidak dapat diambil (kemungkinan diblokir anti-bot).",
    }


def parse_youtube(url: str) -> dict:
    title = ""
    author = ""
    views = 0
    thumbnail = ""
    source = "youtube_html"

    try:
        final_url, raw = http_get(url, timeout=10)
        m_title = re.search(r'"videoDetails"\s*:\s*\{.*?"title"\s*:\s*"((?:[^"\\]|\\.)*)"', raw, re.DOTALL)
        if m_title:
            title = json.loads('"' + m_title.group(1) + '"')
        m_views = re.search(r'"viewCount"\s*:\s*"(\d+)"', raw)
        if m_views:
            views = int(m_views.group(1))
        m_author = re.search(r'"author"\s*:\s*"((?:[^"\\]|\\.)*)"', raw)
        if m_author:
            author = json.loads('"' + m_author.group(1) + '"')

        if not title:
            og = extract_og(raw)
            title = og.get("title", "")
            thumbnail = og.get("thumbnail", "")
    except Exception:
        final_url = url

    if not title:
        oe = fetch_oembed(
            "https://www.youtube.com/oembed?format=json&url=" + urllib.parse.quote(final_url, safe="")
        )
        if oe:
            title = oe.get("title") or ""
            author = author or oe.get("author_name") or ""
            thumbnail = thumbnail or oe.get("thumbnail_url") or ""
            source = "oembed"

    return {
        "ok": bool(title or views),
        "platform": "youtube",
        "title": title[:250],
        "author": author[:100],
        "views": views,
        "likes": 0,
        "thumbnail": thumbnail,
        "source": source,
        "error": None if (title or views) else "Metadata YouTube tidak dapat diambil.",
    }


def parse_generic(url: str, platform: str) -> dict:
    try:
        _, raw = http_get(url, timeout=10)
        og = extract_og(raw)
        title = og.get("title", "")
        return {
            "ok": bool(title),
            "platform": platform,
            "title": title[:250],
            "author": "",
            "views": 0,
            "likes": 0,
            "thumbnail": og.get("thumbnail", ""),
            "source": "opengraph",
            "error": None if title else "Halaman memblokir akses otomatis (silakan isi judul & views manual).",
        }
    except Exception as exc:
        return {
            "ok": False,
            "platform": platform,
            "title": "",
            "author": "",
            "views": 0,
            "likes": 0,
            "thumbnail": "",
            "source": "none",
            "error": f"Gagal mengambil metadata: {exc}",
        }


def main():
    if len(sys.argv) < 2 or not sys.argv[1].strip():
        print(json.dumps({"ok": False, "error": "URL wajib diisi."}))
        return

    url = sys.argv[1].strip()
    parsed = urllib.parse.urlparse(url)
    if parsed.scheme not in ("http", "https") or not parsed.netloc:
        print(json.dumps({"ok": False, "error": "Format URL tidak valid."}))
        return

    res = try_yt_dlp(url)
    if not res:
        platform = detect_platform(url)
        if platform == "tiktok":
            res = parse_tiktok(url)
        elif platform == "youtube":
            res = parse_youtube(url)
        else:
            res = parse_generic(url, platform)

    print(json.dumps(res, ensure_ascii=False))


if __name__ == "__main__":
    main()
