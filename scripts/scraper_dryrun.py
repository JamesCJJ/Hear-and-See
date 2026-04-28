#!/usr/bin/env python3
"""
Dry-run harness for cinema scrapers.

Mirrors the PHP scraper logic (filters, caption mapping, column projection)
without touching a database, so we can verify each chain's pipeline produces
the same row structure before writing PHP/DB integration.

Add a chain by writing a new Adapter subclass and registering it in ADAPTERS.

Usage:
  scripts/scraper_dryrun.py event
  scripts/scraper_dryrun.py hoyts --days 3 --json out.json
  scripts/scraper_dryrun.py event hoyts --diff
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import time
import unicodedata
import urllib.request
from dataclasses import dataclass, field
from datetime import date, datetime, timedelta
from typing import Any, Iterable


HTTP_TIMEOUT = 30


@dataclass
class CinemaSource:
    chain: str
    cinema_name: str
    cinema_sessions_url: str
    cinema_url: str


@dataclass
class DryRunResult:
    chain: str
    source: CinemaSource
    movies: list[dict[str, Any]] = field(default_factory=list)
    sessions: list[dict[str, Any]] = field(default_factory=list)
    counts: dict[str, int] = field(default_factory=dict)


def http_get_json(url: str) -> Any:
    req = urllib.request.Request(
        url,
        headers={
            "Accept": "application/json, text/plain, */*",
            "User-Agent": "HearAndSee/1.0 ScraperDryRun",
        },
    )
    with urllib.request.urlopen(req, timeout=HTTP_TIMEOUT) as resp:
        if resp.status != 200:
            raise RuntimeError(f"HTTP {resp.status} for {url}")
        return json.loads(resp.read().decode("utf-8"))


def http_post_json(url: str, body: bytes, headers: dict[str, str]) -> Any:
    req = urllib.request.Request(url, data=body, headers=headers, method="POST")
    with urllib.request.urlopen(req, timeout=HTTP_TIMEOUT) as resp:
        if resp.status != 200:
            raise RuntimeError(f"HTTP {resp.status} for {url}")
        return json.loads(resp.read().decode("utf-8"))


def slugify(title: str) -> str:
    """Mirror Cake\\Utility\\Text::slug closely enough for comparison."""
    decomposed = unicodedata.normalize("NFKD", title)
    ascii_only = decomposed.encode("ascii", "ignore").decode("ascii")
    slug = re.sub(r"[^A-Za-z0-9]+", "-", ascii_only).strip("-").lower()
    return slug or "movie"


def parse_iso(value: str) -> datetime:
    # Accept "...Z" and "...+00:00" and naive "YYYY-MM-DDTHH:MM:SS"
    cleaned = value.replace("Z", "+00:00") if value.endswith("Z") else value
    return datetime.fromisoformat(cleaned)


# --------------------------------------------------------------------------
# Adapters
# --------------------------------------------------------------------------


class Adapter:
    chain: str = ""

    def default_source(self) -> CinemaSource:
        raise NotImplementedError

    def run(self, source: CinemaSource, days: int, delay: float) -> DryRunResult:
        raise NotImplementedError

    # ---- shared projections (match PHP service column names) ----

    def project_movie(self, *, title: str, release_date: str | None, release_year: int | None,
                      poster_url: str) -> dict[str, Any]:
        return {
            "source_chain": self.chain,
            "title": title,
            "slug": slugify(title) + (f"-{release_year}" if release_year else ""),
            "poster_url": poster_url,
            "release_date": release_date,
            "release_year": release_year,
        }

    def project_session(self, *, movie_title: str, cinema_name: str, caption_type: str,
                        start_dt: datetime, booking_url: str) -> dict[str, Any]:
        return {
            "chain": self.chain,
            "movie_title": movie_title,           # joins to movies.title
            "cinema_name": cinema_name,           # joins to cinema_sources.cinema_name
            "caption_type": caption_type,
            "session_start": start_dt.strftime("%Y-%m-%d %H:%M:%S"),
            "session_date": start_dt.strftime("%Y-%m-%d"),
            "session_time_display": start_dt.strftime("%-I:%M %p"),
            "session_day": start_dt.strftime("%a"),
            "booking_url": booking_url,
            "iso_date_t": "'" + start_dt.strftime("%Y-%m-%dT%H:%M:%S"),
            "is_accessible": True,
        }


class EventAdapter(Adapter):
    chain = "Event"

    def default_source(self) -> CinemaSource:
        return CinemaSource(
            chain="Event",
            cinema_name="Event George Street",
            cinema_sessions_url="https://www.eventcinemas.com.au/Cinema/George-Street/Sessions",
            cinema_url="https://www.eventcinemas.com.au/Cinema/George-Street",
        )

    @staticmethod
    def caption_type(attributes: list[dict[str, Any]]) -> str | None:
        for attr in attributes or []:
            code = (attr.get("Code") or "").strip()
            if code == "ENG SUBS":
                return "English Subtitles"
            if code == "Open Captions":
                return "Open Captions"
        return None

    def run(self, source: CinemaSource, days: int, delay: float) -> DryRunResult:
        result = DryRunResult(chain=self.chain, source=source)
        today = date.today()
        dates = [(today + timedelta(days=i)).isoformat() for i in range(days)]

        requests_attempted = 0
        movies_upserted = 0
        sessions_saved = 0
        errors = 0

        for d in dates:
            sep = "&" if "?" in source.cinema_sessions_url else "?"
            url = f"{source.cinema_sessions_url}{sep}date={d}"
            requests_attempted += 1
            if delay > 0:
                time.sleep(delay)
            try:
                payload = http_get_json(url)
            except Exception as e:
                errors += 1
                print(f"  ! {url} → {e}", file=sys.stderr)
                continue

            for movie_payload in (payload.get("Data", {}) or {}).get("Movies", []) or []:
                title = (movie_payload.get("Name") or "").strip()
                if not title:
                    continue

                released_at = (movie_payload.get("ReleasedAt") or "").strip()
                release_date = release_year = None
                if released_at:
                    try:
                        rel = parse_iso(released_at)
                        release_date = rel.strftime("%Y-%m-%d")
                        release_year = rel.year
                    except Exception:
                        pass

                movie_row = self.project_movie(
                    title=title,
                    release_date=release_date,
                    release_year=release_year,
                    poster_url=movie_payload.get("PosterUrl") or "",
                )

                for cinema_model in movie_payload.get("CinemaModels") or []:
                    for sess in cinema_model.get("Sessions") or []:
                        ct = self.caption_type(sess.get("Attributes") or [])
                        if ct is None:
                            continue
                        start_raw = sess.get("StartTime") or ""
                        if not start_raw:
                            continue
                        try:
                            start_dt = parse_iso(start_raw)
                        except Exception:
                            continue

                        result.movies.append(movie_row)
                        movies_upserted += 1
                        result.sessions.append(self.project_session(
                            movie_title=title,
                            cinema_name=source.cinema_name,
                            caption_type=ct,
                            start_dt=start_dt,
                            booking_url=sess.get("BookingUrl") or source.cinema_url,
                        ))
                        sessions_saved += 1

        result.counts = {
            "sources_processed": 1,
            "requests_attempted": requests_attempted,
            "movies_upserted": movies_upserted,
            "sessions_saved": sessions_saved,
            "errors": errors,
        }
        return result


class HoytsAdapter(Adapter):
    chain = "Hoyts"
    MOVIES_URL = "https://apim.hoyts.com.au/au/cinemaapi/api/movies"
    POSTER_BASE = "https://images.hoyts.com.au/"

    def default_source(self) -> CinemaSource:
        return CinemaSource(
            chain="Hoyts",
            cinema_name="Hoyts Bankstown",
            cinema_sessions_url="https://apim.hoyts.com.au/au/cinemaapi/api/sessions/BANKTN",
            cinema_url="https://www.hoyts.com.au/cinemas/bankstown",
        )

    @staticmethod
    def caption_type(tags: list[str]) -> str | None:
        for tag in tags or []:
            code = (tag or "").strip()
            if code == "CC":
                return "Closed Captions"
            if code == "OC":
                return "Open Captions"
        return None

    def run(self, source: CinemaSource, days: int, delay: float) -> DryRunResult:
        result = DryRunResult(chain=self.chain, source=source)
        today = date.today()
        cutoff = today + timedelta(days=days)

        movie_index: dict[str, dict[str, Any]] = {}
        for m in http_get_json(self.MOVIES_URL):
            vid = (m.get("vistaId") or "").strip()
            if vid:
                movie_index[vid] = m

        requests_attempted = 1
        movies_upserted = 0
        sessions_saved = 0
        errors = 0

        if delay > 0:
            time.sleep(delay)
        try:
            sessions_payload = http_get_json(source.cinema_sessions_url)
        except Exception as e:
            errors += 1
            print(f"  ! {source.cinema_sessions_url} → {e}", file=sys.stderr)
            sessions_payload = []
        requests_attempted += 1

        for sess in sessions_payload or []:
            if sess.get("disabled") is True:
                continue
            start_raw = sess.get("date") or ""
            if not start_raw:
                continue
            try:
                start_dt = parse_iso(start_raw)
            except Exception:
                continue
            sess_date = start_dt.date()
            if sess_date < today or sess_date >= cutoff:
                continue

            ct = self.caption_type(sess.get("originalTags") or [])
            if ct is None:
                continue

            vid = (sess.get("movieId") or "").strip()
            movie_payload = movie_index.get(vid)
            if movie_payload is None:
                continue

            title = (movie_payload.get("name") or "").strip()
            if not title:
                continue

            released_at = (movie_payload.get("releaseDate") or "").strip()
            release_date = release_year = None
            if released_at:
                try:
                    rel = parse_iso(released_at)
                    release_date = rel.strftime("%Y-%m-%d")
                    release_year = rel.year
                except Exception:
                    pass

            poster_path = (movie_payload.get("posterImage") or "").strip()
            poster_url = "" if not poster_path else self.POSTER_BASE + poster_path.lstrip("/")

            result.movies.append(self.project_movie(
                title=title,
                release_date=release_date,
                release_year=release_year,
                poster_url=poster_url,
            ))
            movies_upserted += 1
            result.sessions.append(self.project_session(
                movie_title=title,
                cinema_name=source.cinema_name,
                caption_type=ct,
                start_dt=start_dt,
                booking_url=source.cinema_url,
            ))
            sessions_saved += 1

        result.counts = {
            "sources_processed": 1,
            "requests_attempted": requests_attempted,
            "movies_upserted": movies_upserted,
            "sessions_saved": sessions_saved,
            "errors": errors,
        }
        return result


class VillageAdapter(Adapter):
    chain = "Village"
    ALGOLIA_BASE = "https://31xt513at5-dsn.algolia.net/1/indexes/sessions_prod/query"
    ALGOLIA_APP_ID = "31XT513AT5"
    ALGOLIA_API_KEY = "c32765bfd13f88a749a4f07d014a7e23"
    ALGOLIA_AGENT = "Algolia for JavaScript (5.46.2); Search (5.46.2); Browser"

    def default_source(self) -> CinemaSource:
        return CinemaSource(
            chain="Village",
            cinema_name="Village Doncaster",
            cinema_sessions_url=f"{self.ALGOLIA_BASE}?cinemaId=301",
            cinema_url="https://villagecinemas.com.au/cinemas/doncaster",
        )

    @staticmethod
    def caption_types(attrs: list[dict[str, Any]]) -> list[str]:
        found: dict[str, bool] = {}
        for a in attrs or []:
            code = (a.get("vistaAttributeCode") or "").strip()
            typ = (a.get("type") or "").strip()
            if code == "CC" and typ == "Accessibility":
                found["Closed Captions"] = True
            elif code == "English" and typ == "Language":
                found["English Subtitles"] = True
        return list(found.keys())

    def run(self, source: CinemaSource, days: int, delay: float) -> DryRunResult:
        result = DryRunResult(chain=self.chain, source=source)

        # Extract cinemaId from the URL
        from urllib.parse import urlparse, parse_qs
        qs = parse_qs(urlparse(source.cinema_sessions_url).query)
        cinema_id = (qs.get("cinemaId") or [""])[0]
        if not cinema_id:
            raise RuntimeError(f"Could not extract cinemaId from {source.cinema_sessions_url}")

        start_ts = int(time.time())
        end_ts = start_ts + days * 86400

        algolia_params = (
            f'facetFilters=[["cinema.cinemaId:{cinema_id} "]]'
            f'&numericFilters=[["timestamp.sessionStart >= {start_ts}",'
            f'"timestamp.sessionStart <= {end_ts} "]]'
            f'&hitsPerPage=1000'
        )
        body = json.dumps({"params": algolia_params}).encode("utf-8")

        from urllib.parse import urlencode
        url = f"{self.ALGOLIA_BASE}?" + urlencode({
            "x-algolia-agent": self.ALGOLIA_AGENT,
            "x-algolia-api-key": self.ALGOLIA_API_KEY,
            "x-algolia-application-id": self.ALGOLIA_APP_ID,
        })

        requests_attempted = 1
        movies_upserted = 0
        sessions_saved = 0
        errors = 0

        if delay > 0:
            time.sleep(delay)
        try:
            payload = http_post_json(url, body, {
                "Accept": "application/json",
                "Content-Type": "text/plain",
                "Origin": "https://villagecinemas.com.au",
                "User-Agent": "HearAndSee/1.0 ScraperDryRun",
            })
        except Exception as e:
            errors += 1
            print(f"  ! Algolia → {e}", file=sys.stderr)
            payload = {}

        for hit in payload.get("hits") or []:
            if not isinstance(hit, dict):
                continue
            movie_data = hit.get("movie") or {}
            title = (movie_data.get("title") or "").strip()
            if not title:
                continue
            start_raw = (hit.get("showtime") or "").strip()
            if not start_raw:
                continue

            cts = self.caption_types(hit.get("secondaryAttributes") or [])
            if not cts:
                continue

            try:
                start_dt = parse_iso(start_raw)
            except Exception:
                continue

            released_at = (movie_data.get("releaseDate") or "").strip()
            release_date = release_year = None
            if released_at:
                try:
                    rel = parse_iso(released_at)
                    release_date = rel.strftime("%Y-%m-%d")
                    release_year = rel.year
                except Exception:
                    pass

            poster_url = ""
            poster = movie_data.get("poster")
            if isinstance(poster, dict):
                image = poster.get("image")
                if isinstance(image, dict):
                    poster_url = (image.get("url") or "").strip()

            movie_row = self.project_movie(
                title=title,
                release_date=release_date,
                release_year=release_year,
                poster_url=poster_url,
            )

            for ct in cts:
                result.movies.append(movie_row)
                movies_upserted += 1
                result.sessions.append(self.project_session(
                    movie_title=title,
                    cinema_name=source.cinema_name,
                    caption_type=ct,
                    start_dt=start_dt,
                    booking_url=source.cinema_url,
                ))
                sessions_saved += 1

        result.counts = {
            "sources_processed": 1,
            "requests_attempted": requests_attempted,
            "movies_upserted": movies_upserted,
            "sessions_saved": sessions_saved,
            "errors": errors,
        }
        return result


class PalaceAdapter(Adapter):
    chain = "Palace"
    MOVIE_DETAIL_URL = "https://prod-api.palace-cinemas.workers.dev/movies/"
    NEXT_START = 'id="__NEXT_DATA__" type="application/json">'
    NEXT_END = "</script>"

    def default_source(self) -> CinemaSource:
        return CinemaSource(
            chain="Palace",
            cinema_name="Palace Westgarth Cinema",
            cinema_sessions_url="https://www.palacecinemas.com.au/cinemas/palace-westgarth",
            cinema_url="https://www.palacecinemas.com.au/cinemas/palace-westgarth",
        )

    def fetch_cinema_sessions(self, url: str) -> list[dict[str, Any]]:
        req = urllib.request.Request(url, headers={
            "Accept": "text/html",
            "User-Agent": "HearAndSee/1.0 ScraperDryRun",
        })
        with urllib.request.urlopen(req, timeout=HTTP_TIMEOUT) as resp:
            html = resp.read().decode("utf-8", errors="replace")
        s = html.find(self.NEXT_START)
        if s < 0:
            raise RuntimeError("__NEXT_DATA__ not found")
        s += len(self.NEXT_START)
        e = html.find(self.NEXT_END, s)
        data = json.loads(html[s:e])
        sessions = data.get("props", {}).get("pageProps", {}).get("sessions") or []
        return sessions if isinstance(sessions, list) else []

    @staticmethod
    def caption_types(session: dict[str, Any], movie_has_eng_subs: bool) -> list[str]:
        types: dict[str, bool] = {}
        if session.get("closeCaption") is True:
            types["Closed Captions"] = True
        attr = (session.get("displayAttributeText") or "").strip().upper()
        if attr == "OPEN CAPTIONS":
            types["Open Captions"] = True
        if movie_has_eng_subs:
            types["English Subtitles"] = True
        return list(types.keys())

    def run(self, source: CinemaSource, days: int, delay: float) -> DryRunResult:
        result = DryRunResult(chain=self.chain, source=source)
        today = date.today()
        cutoff = today + timedelta(days=days)

        requests_attempted = 1
        movies_upserted = 0
        sessions_saved = 0
        errors = 0

        if delay > 0:
            time.sleep(delay)
        try:
            cinema_movies = self.fetch_cinema_sessions(source.cinema_sessions_url)
        except Exception as e:
            errors += 1
            print(f"  ! {source.cinema_sessions_url} → {e}", file=sys.stderr)
            cinema_movies = []

        movie_slugs = sorted({(m.get("slug") or "").strip() for m in cinema_movies if (m.get("slug") or "").strip()})
        has_eng_subs: dict[str, bool] = {}
        print(f"  fetching language for {len(movie_slugs)} movies...", file=sys.stderr)
        for slug in movie_slugs:
            requests_attempted += 1
            if delay > 0:
                time.sleep(delay)
            try:
                details = http_get_json(self.MOVIE_DETAIL_URL + slug)
                lang = (details.get("language") or "")
                has_eng_subs[slug] = "english subtitles" in lang.lower()
            except Exception as e:
                errors += 1
                has_eng_subs[slug] = False

        for movie_data in cinema_movies:
            if not isinstance(movie_data, dict):
                continue
            title = (movie_data.get("title") or "").strip()
            if not title:
                continue
            slug = (movie_data.get("slug") or "").strip()
            movie_eng_subs = has_eng_subs.get(slug, False)

            released_at = (movie_data.get("releaseDateUtc") or "").strip()
            release_date = release_year = None
            if released_at:
                try:
                    rel = parse_iso(released_at)
                    release_date = rel.strftime("%Y-%m-%d")
                    release_year = rel.year
                except Exception:
                    pass

            poster_url = (movie_data.get("heroImage") or "").strip()
            movie_row = self.project_movie(
                title=title,
                release_date=release_date,
                release_year=release_year,
                poster_url=poster_url,
            )

            for sess in movie_data.get("sessions") or []:
                start_raw = (sess.get("date") or "").strip()
                if not start_raw:
                    continue
                try:
                    start_dt = parse_iso(start_raw)
                except Exception:
                    continue
                # Palace dates are UTC; convert to naive local for the date check
                sess_date = start_dt.date()
                if sess_date < today or sess_date >= cutoff:
                    continue

                cts = self.caption_types(sess, movie_eng_subs)
                if not cts:
                    continue

                booking_url = f"https://www.palacecinemas.com.au/movies/{slug}" if slug else source.cinema_url

                for ct in cts:
                    result.movies.append(movie_row)
                    movies_upserted += 1
                    result.sessions.append(self.project_session(
                        movie_title=title,
                        cinema_name=source.cinema_name,
                        caption_type=ct,
                        start_dt=start_dt,
                        booking_url=booking_url,
                    ))
                    sessions_saved += 1

        result.counts = {
            "sources_processed": 1,
            "requests_attempted": requests_attempted,
            "movies_upserted": movies_upserted,
            "sessions_saved": sessions_saved,
            "errors": errors,
        }
        return result


ADAPTERS: dict[str, Adapter] = {
    "event": EventAdapter(),
    "hoyts": HoytsAdapter(),
    "village": VillageAdapter(),
    "palace": PalaceAdapter(),
}


# --------------------------------------------------------------------------
# Output
# --------------------------------------------------------------------------


MOVIE_COLS = ["source_chain", "title", "slug", "poster_url", "release_date", "release_year"]
SESSION_COLS = [
    "chain", "movie_title", "cinema_name", "caption_type",
    "session_start", "session_date", "session_time_display", "session_day",
    "booking_url", "iso_date_t", "is_accessible",
]


def truncate(value: Any, n: int = 60) -> str:
    s = "" if value is None else str(value)
    return s if len(s) <= n else s[: n - 1] + "…"


def print_result(result: DryRunResult, sample: int = 3) -> None:
    print(f"\n=== {result.chain}: {result.source.cinema_name} ===")
    print(f"  URL: {result.source.cinema_sessions_url}")
    print(f"  Counts: {result.counts}")
    print(f"  Movies (showing {min(sample, len(result.movies))} of {len(result.movies)}):")
    for row in result.movies[:sample]:
        for col in MOVIE_COLS:
            print(f"    {col:14s} {truncate(row.get(col))}")
        print("    ---")
    print(f"  Sessions (showing {min(sample, len(result.sessions))} of {len(result.sessions)}):")
    for row in result.sessions[:sample]:
        for col in SESSION_COLS:
            print(f"    {col:22s} {truncate(row.get(col))}")
        print("    ---")


def print_diff(results: list[DryRunResult]) -> None:
    print("\n=== Schema diff ===")
    movie_keys = [set(r.movies[0].keys()) if r.movies else set() for r in results]
    session_keys = [set(r.sessions[0].keys()) if r.sessions else set() for r in results]
    print(f"  movie  columns: " + " | ".join(
        f"{r.chain}={sorted(k)}" for r, k in zip(results, movie_keys)))
    print(f"  session columns: " + " | ".join(
        f"{r.chain}={sorted(k)}" for r, k in zip(results, session_keys)))
    if movie_keys and len(set(map(frozenset, movie_keys))) == 1:
        print("  ✓ movie column sets identical")
    else:
        print("  ✗ movie column sets DIFFER")
    if session_keys and len(set(map(frozenset, session_keys))) == 1:
        print("  ✓ session column sets identical")
    else:
        print("  ✗ session column sets DIFFER")


def main() -> int:
    p = argparse.ArgumentParser(description="Cinema scraper dry-run.")
    p.add_argument("chains", nargs="+", choices=sorted(ADAPTERS), help="One or more chains.")
    p.add_argument("--days", type=int, default=3, help="Days forward (default: 3).")
    p.add_argument("--delay", type=float, default=0, help="Per-request delay in seconds.")
    p.add_argument("--sample", type=int, default=3, help="Sample rows printed per section.")
    p.add_argument("--json", metavar="PATH", help="Write full results to a JSON file.")
    p.add_argument("--diff", action="store_true", help="Print schema diff across chains.")
    args = p.parse_args()

    results: list[DryRunResult] = []
    for chain in args.chains:
        adapter = ADAPTERS[chain]
        source = adapter.default_source()
        print(f"Running {adapter.chain} dry-run against {source.cinema_name}...", file=sys.stderr)
        result = adapter.run(source=source, days=args.days, delay=args.delay)
        results.append(result)
        print_result(result, sample=args.sample)

    if args.diff or len(results) > 1:
        print_diff(results)

    if args.json:
        payload = [{
            "chain": r.chain,
            "source": r.source.__dict__,
            "counts": r.counts,
            "movies": r.movies,
            "sessions": r.sessions,
        } for r in results]
        with open(args.json, "w", encoding="utf-8") as fh:
            json.dump(payload, fh, indent=2, ensure_ascii=False)
        print(f"\nWrote JSON: {args.json}", file=sys.stderr)

    return 0


if __name__ == "__main__":
    sys.exit(main())
