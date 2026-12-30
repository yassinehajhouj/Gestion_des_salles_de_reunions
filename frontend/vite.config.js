import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";

// Les appels à l'API et les photos sont relayés vers Django : pas de CORS à configurer.
const django = { target: process.env.API_URL ?? "http://127.0.0.1:8000", changeOrigin: false };

export default defineConfig({
  plugins: [react()],
  server: { port: 3000, strictPort: true, proxy: { "/api": django, "/media": django } },
});
