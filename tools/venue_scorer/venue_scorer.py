#!/usr/bin/env python3
"""
EPK Venue Scorer — score venues against your band's EPK using an LLM.

Fetches your band context from the WP EPK REST API, evaluates each venue
for genre/vibe fit, and generates a tailored outreach email draft.

Usage:
    # Score a single venue:
    python venue_scorer.py --venue-name "The Rathskeller" \
                           --venue-city "Indianapolis" \
                           --venue-description "Live music biergarten, books cover bands"

    # Score venues from a JSON file:
    python venue_scorer.py --venues-file venues.json

    # Dry run (no LLM call, prints sample output):
    python venue_scorer.py --dry-run --venue-name "Test Venue"

    # Post results back to WordPress:
    python venue_scorer.py --venues-file venues.json --post-back

Config is loaded from config.yaml (or --config path).
"""

import argparse
import json
import sys
from pathlib import Path

import requests
import yaml

# ---------------------------------------------------------------------------
# Config
# ---------------------------------------------------------------------------

def load_config(path: str) -> dict:
    """Load YAML config file."""
    p = Path(path)
    if not p.exists():
        print(f"[!] Config file not found: {path}", file=sys.stderr)
        print("    Copy config.example.yaml → config.yaml and fill in your keys.", file=sys.stderr)
        sys.exit(1)
    with open(p) as f:
        return yaml.safe_load(f)


# ---------------------------------------------------------------------------
# WP EPK API
# ---------------------------------------------------------------------------

def fetch_band_data(base_url: str, artist_id: int) -> dict:
    """GET /wp-json/wp-epk/v1/artist/{id}/summary"""
    url = f"{base_url.rstrip('/')}/wp-json/wp-epk/v1/artist/{artist_id}/summary"
    print(f"[*] Fetching band data from {url}")
    resp = requests.get(url, timeout=15)
    resp.raise_for_status()
    return resp.json()


def post_outreach(base_url: str, artist_id: int, entry: dict,
                  wp_user: str, wp_app_password: str) -> dict:
    """POST /wp-json/wp-epk/v1/artist/{id}/outreach"""
    url = f"{base_url.rstrip('/')}/wp-json/wp-epk/v1/artist/{artist_id}/outreach"
    resp = requests.post(
        url,
        json=entry,
        auth=(wp_user, wp_app_password),
        timeout=15,
    )
    resp.raise_for_status()
    return resp.json()


# ---------------------------------------------------------------------------
# LLM scoring
# ---------------------------------------------------------------------------

SCORING_PROMPT = """You are an expert music booking consultant.

## Band Context
{band_json}

## Target Venue
Name: {venue_name}
City: {venue_city}
Description: {venue_description}

## Task
Evaluate whether this venue is a good fit for booking this band. Consider:
- Genre alignment (does the venue book this type of music?)
- Vibe/atmosphere match
- Technical feasibility (capacity, sound setup)

Respond in EXACTLY this JSON format and nothing else:
{{
  "match_score": <integer 1-100>,
  "reasoning": "<2-3 sentences explaining the score>",
  "email_draft": "<3-sentence outreach email to the venue's booking contact, tailored to their vibe>"
}}
"""


def score_venue_gemini(band_data: dict, venue: dict, api_key: str) -> dict:
    """Call Google Gemini to score a venue."""
    try:
        import google.generativeai as genai
    except ImportError:
        print("[!] google-generativeai not installed. Run: pip install google-generativeai", file=sys.stderr)
        sys.exit(1)

    genai.configure(api_key=api_key)
    model = genai.GenerativeModel("gemini-2.0-flash")

    prompt = SCORING_PROMPT.format(
        band_json=json.dumps(band_data, indent=2),
        venue_name=venue.get("venue_name", "Unknown"),
        venue_city=venue.get("venue_city", ""),
        venue_description=venue.get("venue_description", "No description provided"),
    )

    response = model.generate_content(prompt)
    text = response.text.strip()

    # Strip markdown code fences if the model wraps in ```json ... ```.
    if text.startswith("```"):
        lines = text.split("\n")
        lines = [l for l in lines if not l.startswith("```")]
        text = "\n".join(lines)

    try:
        result = json.loads(text)
    except json.JSONDecodeError:
        print(f"[!] Failed to parse LLM response as JSON:\n{text}", file=sys.stderr)
        result = {"match_score": 0, "reasoning": "Parse error", "email_draft": ""}

    return result


def score_venue_dry_run(band_data: dict, venue: dict) -> dict:
    """Return sample data without calling an LLM."""
    return {
        "match_score": 75,
        "reasoning": f"Dry-run mode. '{venue.get('venue_name', 'Unknown')}' looks like it could be a solid fit for {band_data.get('band_name', 'your band')}.",
        "email_draft": f"Hi there! We're {band_data.get('band_name', 'a band')} and we'd love to play at {venue.get('venue_name', 'your venue')}. Our style covers {', '.join(band_data.get('genres', ['various genres']))} and we bring our own backline. Would love to chat about a date!",
    }


# ---------------------------------------------------------------------------
# Venue loading
# ---------------------------------------------------------------------------

def load_venues_from_file(path: str) -> list[dict]:
    """
    Load venues from a JSON file. Expected format:
    [
        {"venue_name": "...", "venue_city": "...", "venue_description": "..."},
        ...
    ]
    """
    with open(path) as f:
        data = json.load(f)
    if isinstance(data, dict):
        data = [data]
    return data


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------

def main():
    parser = argparse.ArgumentParser(
        description="Score venues against your EPK using an LLM.",
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog=__doc__,
    )
    parser.add_argument("--config", default="config.yaml", help="Path to config YAML (default: config.yaml)")
    parser.add_argument("--venue-name", help="Single venue name")
    parser.add_argument("--venue-city", default="", help="Single venue city")
    parser.add_argument("--venue-description", default="", help="Single venue description")
    parser.add_argument("--venues-file", help="Path to a JSON file of venues")
    parser.add_argument("--post-back", action="store_true", help="POST results back to WP outreach endpoint")
    parser.add_argument("--dry-run", action="store_true", help="Skip LLM calls, output sample data")
    parser.add_argument("--output", help="Write results to this JSON file")
    args = parser.parse_args()

    # Load config.
    config = load_config(args.config)
    base_url   = config.get("wp_base_url", "")
    artist_id  = config.get("artist_id", 0)
    api_key    = config.get("gemini_api_key", "")
    wp_user    = config.get("wp_user", "")
    wp_app_pw  = config.get("wp_app_password", "")

    if not base_url or not artist_id:
        print("[!] wp_base_url and artist_id are required in config.yaml", file=sys.stderr)
        sys.exit(1)

    # Fetch band data.
    if args.dry_run:
        band_data = {
            "id": artist_id,
            "band_name": "Let's Be Sharp",
            "genres": ["80s", "90s", "2000s Party Rock/Pop"],
            "lineup": ["Bethany (Keys/Vox)", "Samm (Guitar/Vox)", "Chris (Drums)", "Tristan (Bass/Vox)"],
            "bio_short": "Central Indiana's premier party rock cover band.",
            "tech_summary": "14-channel input, brings backline, requires house PA + 3-4 monitor mixes",
        }
        print("[*] Dry-run mode — using sample band data")
    else:
        band_data = fetch_band_data(base_url, artist_id)

    # Build venue list.
    venues = []
    if args.venues_file:
        venues = load_venues_from_file(args.venues_file)
        print(f"[*] Loaded {len(venues)} venues from {args.venues_file}")
    elif args.venue_name:
        venues = [{
            "venue_name": args.venue_name,
            "venue_city": args.venue_city,
            "venue_description": args.venue_description,
        }]
    else:
        print("[!] Provide --venue-name or --venues-file", file=sys.stderr)
        sys.exit(1)

    # Score each venue.
    results = []
    for i, venue in enumerate(venues, 1):
        name = venue.get("venue_name", "Unknown")
        print(f"\n[{i}/{len(venues)}] Scoring: {name}")

        if args.dry_run:
            llm_result = score_venue_dry_run(band_data, venue)
        else:
            if not api_key:
                print("[!] gemini_api_key required in config.yaml for live scoring", file=sys.stderr)
                sys.exit(1)
            llm_result = score_venue_gemini(band_data, venue, api_key)

        result = {
            **venue,
            "match_score": llm_result.get("match_score", 0),
            "reasoning": llm_result.get("reasoning", ""),
            "email_draft": llm_result.get("email_draft", ""),
            "status": "lead",
        }
        results.append(result)

        print(f"    Score: {result['match_score']}/100")
        print(f"    Reasoning: {result['reasoning']}")
        print(f"    Email: {result['email_draft'][:120]}...")

        # Post back to WP if requested.
        if args.post_back and not args.dry_run:
            if not wp_user or not wp_app_pw:
                print("    [!] Skipping post-back: wp_user / wp_app_password not set", file=sys.stderr)
            else:
                try:
                    wp_result = post_outreach(base_url, artist_id, result, wp_user, wp_app_pw)
                    print(f"    [✓] Posted to WP (index: {wp_result.get('index', '?')})")
                except requests.HTTPError as e:
                    print(f"    [!] Failed to post to WP: {e}", file=sys.stderr)

    # Output.
    if args.output:
        with open(args.output, "w") as f:
            json.dump(results, f, indent=2)
        print(f"\n[*] Results written to {args.output}")
    else:
        print("\n" + "=" * 60)
        print("RESULTS")
        print("=" * 60)
        print(json.dumps(results, indent=2))


if __name__ == "__main__":
    main()
