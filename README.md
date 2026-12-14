# Fred

Official repository of Fred.

Contains:

- FredWiki
- FredGPT
- Fred Search
- Fred API

Additional Fred may be added as required.

https://everythingisnamedfred.com

Under Circular 12-B, all repository contents are presumed Fred until otherwise ratified.

## Post-Clone Setup

Real `.htaccess` files are excluded from Git via `.gitignore` so secrets are not committed. After cloning:

1. Copy each `.htaccess.example` file to `.htaccess` in the same directory:
   - `api/.htaccess.example` -> `api/.htaccess`
   - `fredgpt/.htaccess.example` -> `fredgpt/.htaccess`
   - `search/.htaccess.example` -> `search/.htaccess`
   - `wiki/.htaccess.example` -> `wiki/.htaccess`

2. Replace `REPLACE_WITH_REAL_TOKEN` with a shared secret string for `FRED_TELEMETRY_TOKEN` in `api/.htaccess`, `fredgpt/.htaccess`, and `search/.htaccess` (all three must use the same value so FredGPT and Fred Search can report query telemetry to `POST /v1/stats` on the Fred API).

*(Alternatively, set `FRED_TELEMETRY_TOKEN` directly in your server or hosting environment for those three apps.)*

3. If desired, set up a repo -> CPanel clone, and configure auto-deploy webhooks so you never have to manually upload freds (aka files) again.

## 📜 License

MIT License © 2026 Anthony Moore (aka Fred) / None Yet Studios (also aka Fred).

All rights, responsibilities, liabilities, acknowledgements, revisions, amendments, and corrections not otherwise specified shall be presumed Fred until ratified under Circular 12-B.
