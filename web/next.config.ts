import type { NextConfig } from "next";

const api = process.env.API_URL ?? "http://127.0.0.1:8000";

const nextConfig: NextConfig = {
  // Di server produksi Nginx yang mengarahkan /api dan /storage ke Laravel.
  // Rewrite ini membuat alamat yang sama berfungsi saat pengembangan.
  async rewrites() {
    return [
      { source: "/api/:path*", destination: `${api}/api/:path*` },
      { source: "/storage/:path*", destination: `${api}/storage/:path*` },
    ];
  },
  turbopack: {
    rules: { "*.css": { loaders: ["@tailwindcss/turbopack"], as: "*.css" } },
  },
};

export default nextConfig;
