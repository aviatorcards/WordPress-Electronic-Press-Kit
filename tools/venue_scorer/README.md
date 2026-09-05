# EPK Venue Scorer

Score potential venues against your band's Electronic Press Kit using an LLM (Google Gemini), and optionally push results back to your WordPress outreach CRM.

## Quick Start

```bash
cd tools/venue_scorer

# 1. Install dependencies
pip install -r requirements.txt

# 2. Configure
cp config.example.yaml config.yaml
# Edit config.yaml — add your WP URL, artist ID, and Gemini API key.

# 3. Score a single venue
python venue_scorer.py \
  --venue-name "The Rathskeller Biergarten" \
  --venue-city "Indianapolis" \
  --venue-description "Live music biergarten, books cover bands Thu-Sat"

# 4. Dry run (no API calls, sample output)
python venue_scorer.py --dry-run --venue-name "Test Venue"
```

## Scoring Multiple Venues

Create a JSON file:

```json
[
  {
    "venue_name": "The Rathskeller Biergarten",
    "venue_city": "Indianapolis",
    "venue_description": "Live music biergarten, books cover bands"
  },
  {
    "venue_name": "The Vogue",
    "venue_city": "Indianapolis",
    "venue_description": "Historic theater, concerts and DJ nights"
  }
]
```

Then:

```bash
python venue_scorer.py --venues-file venues.json --output results.json
```

## Posting Results to WordPress

Results can be pushed back to the WP EPK outreach CRM via the REST API:

1. In WordPress, go to **Users → Profile → Application Passwords** and create one.
2. Add credentials to `config.yaml`:
   ```yaml
   wp_user: "your-username"
   wp_app_password: "xxxx xxxx xxxx xxxx xxxx xxxx"
   ```
3. Run with `--post-back`:
   ```bash
   python venue_scorer.py --venues-file venues.json --post-back
   ```

Each scored venue will appear in the **"7. Outreach / Gigs Contacted"** meta box on the artist's edit screen.

## Config Reference

| Key | Required | Description |
|---|---|---|
| `wp_base_url` | Yes | WordPress site URL (no trailing slash) |
| `artist_id` | Yes | EPK artist post ID |
| `gemini_api_key` | Yes* | Google Gemini API key (*not needed for `--dry-run`) |
| `wp_user` | For `--post-back` | WordPress username |
| `wp_app_password` | For `--post-back` | WordPress Application Password |

## CLI Options

| Flag | Description |
|---|---|
| `--config PATH` | Config file path (default: `config.yaml`) |
| `--venue-name` | Score a single venue by name |
| `--venue-city` | City for single-venue mode |
| `--venue-description` | Description for single-venue mode |
| `--venues-file PATH` | JSON file with an array of venues |
| `--post-back` | POST results to WP outreach endpoint |
| `--dry-run` | Skip LLM/API calls, output sample data |
| `--output PATH` | Write results JSON to file |
