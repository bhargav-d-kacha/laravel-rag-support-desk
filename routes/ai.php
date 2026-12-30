<?php

use App\Mcp\Servers\ResolveDeskServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', ResolveDeskServer::class)->middleware(['auth:sanctum', 'ability:mcp', 'throttle:api']);
