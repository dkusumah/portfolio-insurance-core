<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| RiskExchange is a headless JSON API consumed by two standalone SPAs
| (apps/app and apps/admin), so this service serves no HTML of its own and
| this file intentionally stays free of routes.
|
| The single non-API route — the API host root redirect to the client login
| screen (GET / -> {FRONTEND_URL}/login) — is registered in bootstrap/app.php
| so it runs without session / database middleware. Everything else lives
| under /api/v1 (see routes/api.php).
|
*/
