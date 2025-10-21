# Simple Page Builder

WordPress plugin that creates pages in bulk via a secure REST API with API Keys, rate-limit, logging, and webhook notifications.

## Endpoint
POST /wp-json/pagebuilder/v1/create-pages

Headers:
- X-API-Key
- X-API-Timestamp (unix seconds)
- X-API-Signature = HMAC-SHA256( timestamp + raw_body , api_secret )

Body example:
```json
{
  "request_id": "req_123",
  "pages": [
    {"title":"About","slug":"about","content":"<p>Hello</p>","status":"publish"},
    {"title":"Contact","slug":"contact","status":"draft"}
  ]
}
```
