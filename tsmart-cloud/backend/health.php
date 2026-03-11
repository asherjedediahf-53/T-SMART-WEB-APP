<?php
// Simple health check endpoint
// Used by Railway/Render to verify the container is alive
header('Content-Type: application/json');
echo json_encode(['status' => 'ok', 'service' => 'arkibo-api']);
