# Legiit WP Connector

A WordPress plugin that connects your site to [Legiit Dashboard](https://legiitdashboard.com) for safe, scoped editing of Gutenberg "Safe Edit Zones."

**Only Gutenberg is supported.** Page builders (Elementor, Divi, etc.) are not supported.

---

## Installation

1. Download or build the plugin ZIP:
   ```bash
   cd wp-plugin && zip -r legiit-wp-connector.zip legiit-wp-connector/
   ```
2. In WordPress Admin → Plugins → Add New → Upload Plugin → upload the ZIP.
3. Click **Install Now**, then **Activate**.

## Setup

1. Go to **Settings → Legiit Connector**.
2. Click **Generate Pairing Code**. The code is valid for 10 minutes and single-use.
3. In your Legiit Dashboard, enter the pairing code along with your site URL.
4. The dashboard exchanges the code for a Bearer token via the REST API.

## Creating Zones in the Gutenberg Editor

1. Open any post or page in the Gutenberg editor.
2. Add a **Legiit Safe Edit Zone** block.
3. In the block inspector (right sidebar):
   - Select a **Zone Type** (e.g., `hero_headline`, `faq_block`).
   - Copy the auto-generated **Zone ID** for use in API calls.
4. Fill in the zone content using the tailored editing form.
5. Save/publish the post.

### Zone Types

| Zone Type | Data Shape |
|-----------|------------|
| `hero_headline` | `{ text: string }` |
| `hero_subheadline` | `{ text: string }` |
| `primary_cta` | `{ buttonText: string, buttonUrl: string }` |
| `trust_strip` | `{ items: string[] }` (3–5 items) |
| `faq_block` | `{ items: [{ q, a }] }` (3–10 items) |
| `testimonials_block` | `{ items: [{ name, role, quote }] }` (1–8 items) |
| `service_h1` | `{ text: string }` |
| `service_intro` | `{ text: string }` |
| `service_steps` | `{ items: [{ title, description }] }` (3–8 items) |

## REST API

Base URL: `/wp-json/legiit/v1`

All endpoints (except `POST /pair` and `OPTIONS`) require:
```
Authorization: Bearer <token>
```

### cURL Examples

#### 1. Exchange pairing code for token

```bash
curl -X POST https://yoursite.com/wp-json/legiit/v1/pair \
  -H "Content-Type: application/json" \
  -d '{"pairingCode":"A1B2C3D4E5F6"}'
```

Response:
```json
{
  "token": "abc123...long-token...",
  "tokenId": "tok_abc123",
  "scopes": ["read_site","read_zones","write_zones","rollback","read_logs"],
  "expiresAt": "2026-06-04 12:00:00"
}
```

#### 2. Get site info

```bash
curl https://yoursite.com/wp-json/legiit/v1/site \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Response:
```json
{
  "homeUrl": "https://yoursite.com",
  "siteName": "My Site",
  "wpVersion": "6.7",
  "theme": { "name": "Twenty Twenty-Four", "version": "1.0" },
  "isGutenberg": true
}
```

#### 3. List all zones

```bash
curl https://yoursite.com/wp-json/legiit/v1/zones \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Response:
```json
[
  {
    "zoneId": "550e8400-e29b-41d4-a716-446655440000",
    "zoneType": "hero_headline",
    "postId": 42,
    "postType": "page",
    "postTitle": "Home",
    "postStatus": "publish",
    "permalink": "https://yoursite.com/",
    "lastUpdated": 1709568000,
    "lastUpdatedBy": "tok_abc123"
  }
]
```

#### 4. Get a specific zone

```bash
curl https://yoursite.com/wp-json/legiit/v1/zones/550e8400-e29b-41d4-a716-446655440000 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### 5. Update zone — draft mode

```bash
curl -X POST https://yoursite.com/wp-json/legiit/v1/zones/550e8400-e29b-41d4-a716-446655440000 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "data": { "text": "New Headline Copy" },
    "mode": "draft"
  }'
```

Response:
```json
{
  "success": true,
  "postId": 42,
  "draftPostId": 99,
  "revisionId": 55,
  "previewUrl": "https://yoursite.com/?p=99&preview=true",
  "published": false
}
```

#### 6. Update zone — publish mode

```bash
curl -X POST https://yoursite.com/wp-json/legiit/v1/zones/550e8400-e29b-41d4-a716-446655440000 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "data": { "text": "Final Headline" },
    "mode": "publish"
  }'
```

Response:
```json
{
  "success": true,
  "postId": 42,
  "revisionId": 56,
  "previewUrl": "https://yoursite.com/",
  "published": true
}
```

#### 7. Rollback a zone

```bash
curl -X POST https://yoursite.com/wp-json/legiit/v1/zones/550e8400-e29b-41d4-a716-446655440000/rollback \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"revisionId": 55}'
```

#### 8. Get audit logs

```bash
curl https://yoursite.com/wp-json/legiit/v1/logs \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Draft Preview (Clone Behavior)

When `mode: "draft"` is used:

1. The plugin creates a **draft clone** of the original post.
2. The zone update is applied **only to the clone**.
3. The clone stores metadata:
   - `_legiit_clone_of` → original post ID
   - `_legiit_zone_id` → the zone being edited
4. A WordPress preview URL for the clone is returned.
5. The original post remains **untouched** until publish.

When `mode: "publish"` is used:

1. If a draft clone exists for that zone, the updated zone block is copied from the clone into the original post.
2. The clone is deleted.
3. If no clone exists, the update is applied directly to the original.
4. A revision is always created before any modification.

## Security Model

- **Token Auth**: All API endpoints (except `/pair` and `OPTIONS`) require a valid Bearer token.
- **Hashed Storage**: Tokens and pairing codes are stored as SHA-256 hashes. Plaintext is never stored.
- **Scoped Tokens**: Each token has specific scopes (`read_site`, `read_zones`, `write_zones`, `rollback`, `read_logs`).
- **CORS**: Locked to `https://legiitdashboard.com`. Requests from other origins are rejected with 403.
- **Zone-Only Edits**: The plugin uses `parse_blocks()` and `serialize_blocks()` to modify **only** the target zone block. No other content is touched.
- **Revisions**: A WordPress revision is created before every mutation for easy rollback.

## Rate Limits

- Write endpoints (`write_zones`, `rollback`) are rate-limited to **60 requests per minute per token**.
- Exceeding the limit returns HTTP 429.

## Building Block Assets

If you modify the block source files under `blocks/legiit-zone/src/`, rebuild with:

```bash
cd wp-plugin/legiit-wp-connector
npm install
npm run build
```

For development with hot reload:

```bash
npm run start
```

The build output goes to `blocks/legiit-zone/build/` and is already included in the plugin for ZIP installation.

## Database Tables

The plugin creates three custom tables on activation:

- `{prefix}_legiit_zone_logs` — Audit log of all zone mutations
- `{prefix}_legiit_tokens` — Hashed API tokens with scopes and expiry
- `{prefix}_legiit_pairing_codes` — One-time pairing codes with expiry

## License

GPL-2.0-or-later
