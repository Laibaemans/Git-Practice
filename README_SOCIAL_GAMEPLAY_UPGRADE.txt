GAMEZONE ARENA - SOCIAL + GAMEPLAY UPGRADE

Included improvements:
- Arena Live Chat on the dashboard. Logged-in players can send and receive messages using short polling.
- Profile picture picker on profile.html (JPG, PNG, WEBP; maximum 2 MB).
- Secure avatar upload endpoint with MIME validation and per-user randomized filenames.
- Responsive racing and snake gameplay stages: canvas and neon directional controls are arranged side-by-side on larger screens and stacked below the canvas on mobile.
- Animated neon button feedback and improved game HUD spacing.

IMPORTANT DATABASE STEP (required once):
1. Start Apache and MySQL in XAMPP.
2. Open http://localhost/phpmyadmin
3. Select database gamezone_arena.
4. Open the Import tab, choose database/upgrade_social_features.sql, and run it.
   This adds users.avatar_path and creates chat_messages. Do not run the ALTER TABLE line a second time.

INSTALL:
1. Back up your current GameZoneArena folder.
2. Extract this ZIP and copy the included GameZoneArena folder into C:\xampp\htdocs\ (replace only after backup).
3. Complete the database step above.
4. Ensure PHP file uploads are enabled in php.ini (file_uploads=On; upload_max_filesize at least 2M; post_max_size at least 3M). Restart Apache after php.ini changes.
5. Open http://localhost/GameZoneArena/frontend/index.html

NOTES:
- Chat requires a logged-in account and the database migration. It refreshes new messages every 3 seconds; it is near-real-time polling, not WebSocket push.
- The app uses its existing PHP session and remember-me system.
- Avatar files are stored in frontend/uploads/avatars.
- This is a local educational project. Before public deployment, use HTTPS, set secure cookies, add stronger chat moderation/rate limits, and configure upload storage/permissions.
