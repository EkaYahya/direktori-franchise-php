<?php
// Minimal placeholder SVG generator for no-image state
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="225" viewBox="0 0 400 225">
  <rect width="400" height="225" fill="#1A1A2E"/>
  <rect x="160" y="72" width="80" height="60" rx="8" fill="none" stroke="#F5C518" stroke-width="3"/>
  <circle cx="175" cy="91" r="6" fill="#F5C518"/>
  <polygon points="160,132 190,105 210,120 235,95 260,132" fill="#F5C518" opacity=".7"/>
  <text x="200" y="162" text-anchor="middle" font-family="Arial,sans-serif" font-size="13" fill="rgba(255,255,255,.4)">Belum ada gambar</text>
</svg>';
