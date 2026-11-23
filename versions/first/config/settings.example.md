# Application settings

No `.env` is loaded. PHP's `Config` validates these environment settings. Defaults:

| Setting | Default |
|---|---|
| STS_DATA_DIR | /app/runtime/app inside container |
| STS_LOCK_ATTEMPTS | 10 |
| STS_LOCK_SECONDS | 600 |
| STS_IDLE_SECONDS | 900 |
| STS_WORKPLACE_WEIGHT | 0.6 |
| STS_SCHOOL_WEIGHT | 0.4 |
| STS_SHOW_ILLUSTRATIVE_GRADE | 0 |
| STS_COOKIE_SECURE | 0 for loopback HTTP only |

Boolean settings accept only 0/1. Weights must be finite, nonnegative and sum to 1. Times and attempts have bounds in Config.php. When enabled, the weighted score is explicitly illustrative, never an official school grade. HTTPS deployment and its Secure cookie setting require a separate deployment decision. The local launch script intentionally fixes loopback HTTP settings and the source image is pinned in runtime.json.
